<?php

namespace GIS\CategoryProduct\Livewire\Web\Catalog;

use GIS\CategoryProduct\Facades\ProductFiltersActions;
use GIS\CategoryProduct\Interfaces\CategoryInterface;
use Illuminate\Support\Arr;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class CategoryFilterWire extends Component
{
    public CategoryInterface $category;
    public array $filters = [];

    public array $filterItems = [];
    public bool $isModal = false;

    public function mount(): void
    {
        $this->filters = ProductFiltersActions::getFilters($this->category, true);
        $this->setFilterItems();
    }

    public function render(): View
    {
        // Для range слайдера, иначе он увидит изменения только в одном из фильтров
        $this->dispatch("filter-ready-for-render");
        return view("cp::livewire.web.catalog.category-filter-wire");
    }

    public function applyFilters(): void
    {
        $params = [];

        foreach ($this->filterItems as $key => $value) {
            if (empty($value)) { continue; }

            if (is_array($value) && isset($value["from"])) {
                // Цена и другие range: полный диапазон в URL не пишем
                $item = collect($this->filters)->firstWhere("slug", $key);
                if (
                    $item &&
                    (int) $value["from"] === (int) $item->min &&
                    (int) $value["to"] === (int) $item->max
                ) { continue; }

                $params[$key] = $value;
            } else {
                // Чекбоксы и цвета: массив слагов -> строка через тире
                $params[$key] = implode("-", (array) $value);
            }
        }

        $query = Arr::query($params);
        $this->dispatch("change-filter-query", newQuery: $query, isModal: $this->isModal);
    }

    public function resetFilters(): void
    {
        $query = "";
        $this->setFilterItems();
        $this->dispatch("change-filter-query", newQuery: $query, isModal: $this->isModal);
    }

    #[On("change-filter-query")]
    public function updateFilters(string $newQuery, bool $isModal): void
    {
        if ($isModal == $this->isModal) return;
        $this->setFilterItems($newQuery);
    }

    #[On("sync-filter-url")]
    public function syncFromUrl(string $query): void
    {
        $result = [];
        parse_str($query, $result);

        $this->setFilterItems($result["f"] ?? []);
    }

    protected function setFilterItems(array|string $newQuery = ""): void
    {
        if (is_array($newQuery)) {
            $result = $newQuery;
        } elseif ($newQuery) {
            $result = [];
            parse_str($newQuery, $result);
        } else {
            $queryArray = request()->query();
            $result = $queryArray["f"] ?? [];
        }

        foreach ($this->filters as $item) {
            $raw = $result[$item->slug] ?? null;

            if ($raw === null) {
                $this->filterItems[$item->slug] = match ($item->type) {
                    "checkbox", "color" => [],
                    "range" => ["from" => (int) $item->min, "to" => (int) $item->max],
                    default => null,
                };
                continue;
            }

            if (is_array($raw)) {
                // Массив (range или старые ссылки с [0]/[1])
                $this->filterItems[$item->slug] = $raw;
            } elseif ($item->type === "range") {
                // Range не должен приходить строкой, но подстрахуемся дефолтом
                $this->filterItems[$item->slug] = ["from" => (int) $item->min, "to" => (int) $item->max];
            } else {
                // Строка "am5-am4" -> массив слагов
                $this->filterItems[$item->slug] = explode("-", $raw);
            }
        }
    }
}
