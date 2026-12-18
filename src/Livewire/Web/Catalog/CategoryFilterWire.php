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
        $params = $this->filterItems;

        // Полный диапазон = фильтра нет, не пишем его в URL
        foreach ($this->filters as $item) {
            if ($item->type !== "range") { continue; }
            $value = $params[$item->slug] ?? null;
            if (
                is_array($value) &&
                (int) $value["from"] === (int) $item->min &&
                (int) $value["to"] === (int) $item->max
            ) {
                unset($params[$item->slug]);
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
            // Пробуем брать из запроса напрямую
            $queryArray = request()->query();
            $result = $queryArray["f"] ?? [];
        }

        foreach ($this->filters as $item) {
            if (! empty($result[$item->slug])) {
                $value = $result[$item->slug];
                if (is_string($value) && $item->type !== "range") {
                    $value = explode("-", $value);
                }
            } else {
                $value = match ($item->type) {
                    "checkbox", "color" => [],
                    "range" => [
                        "from" => (int) $item->min,
                        "to" => (int) $item->max,
                    ],
                    default => null,
                };
            }
            $this->filterItems[$item->slug] = $value;
        }
    }
}
