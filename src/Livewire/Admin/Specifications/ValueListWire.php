<?php

namespace GIS\CategoryProduct\Livewire\Admin\Specifications;

use GIS\CategoryProduct\Interfaces\SpecificationInterface;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithoutUrlPagination;
use Livewire\WithPagination;

class ValueListWire extends Component
{
    use WithPagination, WithoutUrlPagination;
    #[Locked]
    public SpecificationInterface $specification;

    public function render(): View
    {
        $values = $this->specification->products()->paginate();
        return view("cp::livewire.admin.specifications.value-list-wire", compact("values"));
    }
}
