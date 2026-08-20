<?php

namespace GIS\CategoryProduct\Livewire\Admin\Specifications;

use GIS\CategoryProduct\Interfaces\SpecificationInterface;
use GIS\CategoryProduct\Traits\SpecificationEditActionsTrait;
use Illuminate\View\View;
use Livewire\Component;

class ShowWire extends Component
{
    use SpecificationEditActionsTrait;

    public SpecificationInterface $specification;

    public function render(): View
    {
        return view("cp::livewire.admin.specifications.show-wire");
    }
}
