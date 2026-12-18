<?php

namespace GIS\CategoryProduct\Facades;

use GIS\CategoryProduct\Helpers\FilterUrlActionsManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static string makeValueSlug(string $value)
 *
 * @see FilterUrlActionsManager
 */
class FilterUrlActions extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return "filter-url-actions";
    }
}
