<?php

namespace GIS\CategoryProduct\Traits;

use GIS\CategoryProduct\Facades\CategoryActions;
use GIS\CategoryProduct\Facades\FilterUrlActions;
use GIS\CategoryProduct\Facades\ProductActions;
use GIS\CategoryProduct\Facades\SpecificationActions;
use GIS\CategoryProduct\Models\Product;
use GIS\ProductVariation\Facades\ProductVariationActions;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait FilterQuery
{
    protected function initQuery(): void
    {
        $productModelClass = config("category-product.customProductModel") ?? Product::class;
        $this->query = $productModelClass::query();
        if (config("product-variation")) {
            if ($this->getCurrentSortDirection() === "desc") { $value = -1; }
            else { $value = config("product-variation.priceSortReplaceNull"); }
            $this->query->select(
                "products.id",
                DB::raw("if (`minimal` is not null, `minimal`, $value) `priceSort`")
            );
        } else {
            $this->query->select("products.id");
        }

        $this->query->whereNotNull("products.published_at");
    }

    protected function initCategoryQuery(): void
    {
        $this->categoryIds = CategoryActions::getChildrenIds($this->category, true);
        $this->query->whereIn("products.category_id", $this->categoryIds);
        $this->fillSlugValues();
    }

    protected function fillSlugValues(): void
    {
        $specInfo = SpecificationActions::getSpecificationInfo(true);
        $specValues = ProductActions::getSpecificationValues($this->category);
        foreach ($specInfo as $item) {
            $this->slugValues[$item->slug] = [
                "id" => $item->id,
                "type" => $item->type,
                "values" => $specValues[$item->id] ?? [],
            ];
        }
        if (config("product-variation")) {
            $this->slugValues[config("product-variation.priceFilterKey")] = [
                "id" => 0,
                "type" => "range"
            ];
        }
    }

    protected function applyFilters(?int $perPage = null): LengthAwarePaginator
    {
        $params = $this->request->input("f", []);
        foreach ($params as $key => $value) {
            if (empty($value)) { continue; }
            if (!isset($this->slugValues[$key])) { continue; }
            if ($this->addValuesToQuery($key, $value)) { continue; }
            if ($this->addRangeToQuery($key, $value, $params)) continue;
        }

        if (config("product-variation") && empty($params[config("product-variation.priceFilterKey")])) {
            $range = ["from" => 0, "to" => 0];
            $ranges = ProductVariationActions::getPriceQuery($range,false);
            $key = config("product-variation.priceFilterKey");
            // joinSub нужен что бы при отсутствии фильтра по цене, выводил все, даже те что пустые
            $this->query->leftJoinSub($ranges, $key, function (JoinClause $join) use ($key) {
                $join->on("products.id", "=", "{$key}.product_id");
            });
        }

        $this->query->groupBy("products.id");
        $this->addSortCondition();

        if (!$perPage) $perPage = config("category-product.categoryProductsPerPage");
        return $this->query->paginate($perPage)->appends($this->request->input());
    }

    protected function addSortCondition(): void
    {
        $sort = $this->request->input("sort-by", "");
        if (empty($sort)) { $sort = config("category-product.defaultSort"); }
        $direction = $this->getCurrentSortDirection();
        if (Schema::hasColumn("products", $sort)) {
            $this->query->orderBy("products.{$sort}", $direction);
        } elseif (config("product-variation") && $sort == "price") {
            $this->query->orderBy("priceSort", $direction);
        }
    }

    protected function getCurrentSortDirection(): string
    {
        $direction = $this->request->input("sort-order", "");
        if (!in_array($direction, ["asc", "desc"])) {
            $direction = config("category-product.defaultSortDirection");
        }
        return $direction;
    }

    protected function addValuesToQuery($key, $value): bool
    {
        if (! in_array($this->slugValues[$key]["type"], ["checkbox", "color"])) { return false; }

        // Нормализация: строка из нового URL, массив из старых ссылок
        $value = is_array($value) ? implode("-", $value) : (string) $value;
        $expanded = $this->expandSlugs($key, $value);

        $checkboxes = DB::table("specification_values")
            ->select("product_id")
            ->whereIn("category_id", $this->categoryIds)
            ->where("specification_id", $this->slugValues[$key]["id"]);

        if (empty($expanded)) {
            // Слаг не распознан: фильтр применяем, но он не находит ничего
            $checkboxes->whereRaw("1 = 0");
        } else {
            $checkboxes->whereIn("value", $expanded);
        }
        $checkboxes->groupBy("product_id");

        $this->query->joinSub($checkboxes, $key, function (JoinClause $join) use ($key) {
            $join->on("products.id", "=", "{$key}.product_id");
        });

        return true;
    }

    protected function addRangeToQuery($key, $value, &$params): bool
    {
        if (config("product-variation") && config("product-variation.priceFilterKey") == $key) {
            $prices = ProductVariationActions::getPricesForCategory($this->category, true);
            if (is_array($prices) && count($prices) > 0) {
                $max = (int) max($prices);
                $min = (int) min($prices);
                $notBetween = $value["from"] != $min || $value["to"] != $max;
            } else { $notBetween = false; }

            if ($notBetween) {
                $ranges = ProductVariationActions::getPriceQuery($value);
                $this->query->joinSub($ranges, $key, function (JoinClause $join) use ($key) {
                    $join->on("products.id", "=", "{$key}.product_id");
                });
            } else {
                // Удалить диапазон, что бы сработало условие по отсутствию цене
                unset($params[$key]);
            }
        } else {
            $ranges = DB::table("specification_values")
                ->select("product_id")
                ->whereIn("category_id", $this->categoryIds)
                ->where("specification_id", $this->slugValues[$key]["id"])
                ->whereBetween("value", [$value["from"], $value["to"]])
                ->groupBy("product_id");

            $this->query->joinSub($ranges, $key, function (JoinClause $join) use ($key) {
                $join->on("products.id", "=", "{$key}.product_id");
            });
        }

        return true;
    }

    protected function expandSlugs(string $key, string $joined): array
    {
        $result = [];
        $isColor = $this->slugValues[$key]["type"] === "color";

        foreach ($this->slugValues[$key]["values"] ?? [] as $raw) {
            $raw = (string) $raw;
            $source = $isColor ? (explode("|", $raw)[0] ?? "") : $raw;
            $slug = FilterUrlActions::makeValueSlug($source);
            if ($slug !== "" && $this->slugInString($joined, $slug)) {
                $result[] = $isColor ? $source : $raw;
            }
        }

        return array_values(array_unique($result));
    }

    protected function slugInString(string $haystack, string $needle): bool
    {
        if ($haystack === $needle) { return true; }
        return str_starts_with($haystack, $needle . "-")
            || str_ends_with($haystack, "-" . $needle)
            || str_contains($haystack, "-" . $needle . "-");
    }
}
