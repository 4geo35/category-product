<?php

namespace GIS\CategoryProduct\Traits;

use GIS\CategoryProduct\Facades\FilterUrlActions;
use GIS\CategoryProduct\Interfaces\CategoryInterface;
use GIS\ProductVariation\Facades\ProductVariationActions;
use Illuminate\Support\Arr;

trait FilterView
{
    protected function setProductValuesToFilter(array &$specInfo, array $specValues): void
    {
        // Записать значения.
        foreach ($specInfo as &$spec) {
            debugbar()->info($spec);
            if (! isset($spec->values)) { $spec->values = []; }

            $specId = $spec->id;
            if (empty($specValues[$specId])) { continue; }

            // Ключ сортировки считаем один раз на значение
            $numericSort = ! empty($spec->numeric_sort);

            $sorted = collect($specValues[$specId])
                ->map(function ($v) use ($numericSort) {
                    return [
                        "v" => $v,
                        "k" => $numericSort
                            ? (float) str_replace(",", ".", preg_replace("/[^0-9,.]/u", "", trim($v)))
                            : trim($v),
                    ];
                })
                ->sort(fn ($a, $b) => $a["k"] <=> $b["k"])
                ->pluck("v") // переиндексировать, чтобы ключи были 0,1,2...
                ->all();

            $spec->values = $sorted;
        }

        // Убрать пустые.
        foreach ($specInfo as $key => $item) {
            if (empty($item->values)) { unset($specInfo[$key]); }
        }
    }

    protected function prepareRangeFilters(&$specInfo): void
    {
        foreach ($specInfo as $key => &$filter) {
            if ($filter->type !== "range") continue;
            $filter->render = $this->checkCanRangeRender($filter);
            if ($filter->render) {
                $filter->min = min($filter->values);
                $filter->max = max($filter->values);
            } else {
                unset($specInfo[$key]);
            }
        }
    }

    protected function checkCanRangeRender($filter): bool
    {
        if (empty($filter->values)) return false;
        if (count($filter->values) <= 1) return false;

        foreach ($filter->values as $value) {
            if (! is_numeric($value)) return false;
        }
        return true;
    }

    protected function prepareCheckboxFilters(&$specInfo): void
    {
        foreach ($specInfo as $key => &$filter) {
            if ($filter->type !== "checkbox") continue;
            $renderValues = [];
            $i = 0;
            foreach ($filter->values as $id => $value) {
                if (empty($value)) continue;
                $slug = FilterUrlActions::makeValueSlug((string)$value);
                if (empty($slug)) continue;

                $i++;
                $renderValues[] = [
                    "id" => $id,
                    "value" => (string) $value,
                    "slug" => $slug,
                    "checked" => false,
                    "inputName" => "check-{$filter->slug}[]",
                    "inputId" => "{$id}-{$filter->slug}-{$i}",
                ];
            }
            $filter->renderValues = $renderValues;
        }
    }

    protected function prepareColorFilters(&$specInfo): void
    {
        foreach ($specInfo as $key => &$filter) {
            if ($filter->type !== "color") continue;
            $renderValues = [];
            $i = 0;
            foreach ($filter->values as $id => $value) {
                $exploded = explode("|", $value);
                if (count($exploded) !== 2) continue;
                if (empty($exploded[0])) continue;
                $slug = FilterUrlActions::makeValueSlug($exploded[0]);
                if (empty($slug)) continue;

                $i++;
                $renderValues[] = [
                    "id" => $id,
                    "value" => $exploded[0],
                    "slug" => $slug,
                    "color" => $exploded[1],
                    "checked" => false,
                    "inputName" => "color-{$filter->slug}[]",
                    "inputId" => "{$id}-{$filter->slug}-{$i}",
                ];
            }
            $filter->renderValues = $renderValues;
        }
    }

    protected function setPriceFilter(CategoryInterface $category, array &$specInfo, bool $includeSubs): void
    {
        if (! config("product-variation")) return;
        $prices = ProductVariationActions::getPricesForCategory($category, $includeSubs);
        if (empty($prices)) return;
        $this->addPricesToSpecInfo($specInfo, $prices);
    }

    protected function addPricesToSpecInfo(array &$specInfo, array $prices): void
    {
        $specInfo[0] = (object) [
            "id" => 0,
            "title" => "Цена",
            "slug" => config('product-variation.priceFilterKey'),
            "filter" => now()->toString(),
            "type" => "range",
            "priority" => -1,
            "values" => $prices,
        ];
    }
}
