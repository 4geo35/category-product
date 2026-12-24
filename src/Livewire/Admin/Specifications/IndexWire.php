<?php

namespace GIS\CategoryProduct\Livewire\Admin\Specifications;

use GIS\CategoryProduct\Models\Specification;
use GIS\CategoryProduct\Traits\SpecificationEditActionsTrait;
use GIS\TraitsHelpers\Facades\BuilderActions;
use Illuminate\View\View;
use Livewire\Component;

class IndexWire extends Component
{
    use SpecificationEditActionsTrait;

    public string $searchTitle = "";
    public bool $hasSearch = false;

    protected function queryString(): array
    {
        return [
            "searchTitle" => ["as" => "title", "except" => ""]
        ];
    }

    public function render(): View
    {
        $this->setGroupList();
        $this->hasSearch = ! empty($this->searchTitle);
        $specificationModelClass = config("category-product.customSpecificationModel") ?? Specification::class;
        $query = $specificationModelClass::query()
            ->with(["group:id,title"]);
        BuilderActions::extendLike($query, $this->searchTitle, "title");
        $specifications = $query
            ->orderBy("priority")
            ->get();
        return view("cp::livewire.admin.specifications.index-wire", compact("specifications"));
    }

    public function clearSearch(): void
    {
        $this->reset("searchTitle");
    }

    public function showCreate(): void
    {
        $this->resetFields();
        if (! $this->checkAuth("create")) { return; }
        $this->setGroupList();
        $this->displayData = true;
    }

    public function store(): void
    {
        if (! $this->checkAuth("create")) { return; }
        $this->validate();

        $specificationModelClass = config("category-product.customSpecificationModel") ?? Specification::class;
        $specificationModelClass::create([
            "title" => trim($this->title),
            "slug" => trim($this->slug),
            "type" => $this->type,
            "group_id" => $this->groupId <= 0 ? null : $this->groupId,
            "in_filter" => $this->inFilter ? now() : null,
            "numeric_sort" => $this->numericSort ? now() : null,
        ]);
        session()->flash("specification-success", "Характеристика успешно добавлена");
        $this->closeData();
        $this->dispatch("update-list");
    }

    public function reorderItems(array $newOrder): void
    {
        if (! $this->checkAuth("order")) { return; }
        foreach ($newOrder as $priority => $id) {
            $this->specificationId = $id;
            $specification = $this->findModel();
            if (! $specification) { continue; }
            $specification->priority = $priority;
            $specification->save();
        }
        $this->resetFields();
    }
}
