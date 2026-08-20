<?php

namespace GIS\CategoryProduct\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use GIS\CategoryProduct\Interfaces\SpecificationInterface;
use GIS\CategoryProduct\Models\Specification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SpecificationController extends Controller
{
    /**
     * @throws AuthorizationException
     */
    public function index(): View
    {
        $specificationModelClass = config("category-product.customSpecificationModel") ?? Specification::class;
        Gate::authorize("viewAny", $specificationModelClass);
        return view("cp::admin.specifications.index");
    }

    /**
     * @throws AuthorizationException
     */
    public function show(SpecificationInterface $specification): View
    {
        Gate::authorize("viewAny", $specification::class);
        return view("cp::admin.specifications.show", compact("specification"));
    }
}
