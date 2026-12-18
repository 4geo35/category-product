<?php

namespace GIS\CategoryProduct\Helpers;

use Illuminate\Support\Str;

class FilterUrlActionsManager
{
    public function makeValueSlug(string $value): string
    {
        return Str::slug($value, "");
    }
}
