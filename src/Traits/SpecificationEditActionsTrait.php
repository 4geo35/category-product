<?php

namespace GIS\CategoryProduct\Traits;

use GIS\CategoryProduct\Interfaces\SpecificationInterface;
use GIS\CategoryProduct\Models\Specification;
use GIS\CategoryProduct\Models\SpecificationGroup;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\Rule;

trait SpecificationEditActionsTrait
{
    public bool $displayData = false;
    public bool $displayDelete = false;

    public int|null $specificationId = null;
    public array $groupList = [];

    public string $title = "";
    public string $slug = "";
    public string|null $groupId = null;
    public string $type = "checkbox";
    public bool $inFilter = false;
    public bool $numericSort = false;

    public function rules(): array
    {
        $uniqueTitleCondition = "unique:specifications,title";
        if ($this->specificationId) $uniqueTitleCondition .= ",{$this->specificationId}";

        $uniqueSlugCondition = "unique:specifications,slug";
        if ($this->specificationId) $uniqueSlugCondition .= ",{$this->specificationId}";

        $existCondition = $this->groupId > 0 ? "exists:specification_groups,id" : "";

        $data = [
            "title" => ["required", "string", "max:150", $uniqueTitleCondition],
            "slug" => ["nullable", "string", "max:150", $uniqueSlugCondition],
            "groupId" => ["nullable", "numeric", $existCondition],
        ];
        if (! $this->specificationId) {
            $data["type"] = ["required", "string", Rule::in(array_keys(config("category-product.specificationTypes")))];
        }
        return $data;
    }

    public function validationAttributes(): array
    {
        return [
            "title" => "Заголовок",
            "groupId" => "Группа",
            "type" => "Тип",
            "slug" => "Адресная строка",
        ];
    }

    public function closeData(): void
    {
        $this->resetFields();
        $this->displayData = false;
    }

    public function showEdit(int $specificationId): void
    {
        $this->resetFields();
        $this->specificationId = $specificationId;
        $specification = $this->findModel();
        if (! $specification) { return; }
        if (! $this->checkAuth("update", $specification)) { return; }

        $this->setGroupList();
        $this->displayData = true;
        $this->title = (string) $specification->title;
        $this->slug = (string) $specification->slug;
        $this->type = (string) $specification->type;
        $this->groupId = $specification->group_id ?? 0;
        $this->inFilter = (bool) $specification->in_filter;
        $this->numericSort = (bool) $specification->numeric_sort;
    }

    public function update(): void
    {
        $specification = $this->findModel();
        if (! $specification) { return; }
        if (! $this->checkAuth("update", $specification)) { return; }
        $this->validate();

        $slugChanged = $specification->slug !== $this->slug;

        $specification->update([
            "title" => trim($this->title),
            "slug" => trim($this->slug),
            "group_id" => $this->groupId <= 0 ? null : $this->groupId,
            "in_filter" => $this->inFilter ? now() : null,
            "numeric_sort" => $this->numericSort ? now() : null,
        ]);

        session()->flash("specification-success", "Характеристика успешно обновлена");
        $this->closeData();

        if ($slugChanged && isset($this->specification)) {
            $this->redirectRoute("admin.specifications.show", ["specification" => $specification]);
        } else if (isset($this->specification)) {
            $this->specification = $specification;
        }
    }

    public function closeDelete(): void
    {
        $this->resetFields();
        $this->displayDelete = false;
    }

    public function showDelete(int $specificationId): void
    {
        $this->resetFields();
        $this->specificationId = $specificationId;
        $specification = $this->findModel();
        if (! $specification) { return; }
        if (! $this->checkAuth("delete", $specification)) { return; }
        $this->displayDelete = true;
    }

    public function confirmDelete(): void
    {
        $specification = $this->findModel();
        if (! $specification) { return; }
        if (! $this->checkAuth("delete", $specification)) { return; }

        if ($specification->variationProducts->count()) {
            session()->flash("specification-error", "Невозможно удалить характеристику, поскольку она отмечена как характеристика вариации");
            $this->closeDelete();
            return;
        }

        $specification->delete();
        session()->flash("specification-success", "Характеристика успешно удалена");
        $this->closeDelete();
        if (isset($this->specification)) {
            $this->redirectRoute("admin.specifications.index");
        }
    }

    protected function checkAuth(string $action, SpecificationInterface $specification = null): bool
    {
        try {
            $specificationModelClass = config("category-product.customSpecificationModel") ?? Specification::class;
            $this->authorize($action, $specification ?? $specificationModelClass);
            return true;
        } catch (AuthorizationException $e) {
            session()->flash("specification-error", "Неавторизованное действие");
            $this->closeData();
            $this->closeDelete();
            return false;
        }
    }

    protected function findModel(): ?SpecificationInterface
    {
        if (isset($this->specification)) { return $this->specification; }
        $specificationModelClass = config("category-product.customSpecificationModel") ?? Specification::class;
        $specification = $specificationModelClass::find($this->specificationId);
        if (! $specification) {
            session()->flash("specification-error", "Характеристика не найдена");
            $this->closeData();
            $this->closeDelete();
            return null;
        }
        return $specification;
    }

    protected function resetFields(): void
    {
        $this->reset(["title", "specificationId", "groupList", "groupId", "type", "inFilter", "slug", "numericSort"]);
    }

    protected function setGroupList(): void
    {
        $groupModelClass = config("category-product.customSpecificationGroupModel") ?? SpecificationGroup::class;
        $groups = $groupModelClass::query()
            ->select("id", "title")
            ->orderBy("title")
            ->get();
        $this->groupList = [];
        foreach ($groups as $group) {
            $this->groupList[] = (object) [
                "id" => $group->id,
                "title" => $group->title,
            ];
        }
    }
}
