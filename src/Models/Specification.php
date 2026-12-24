<?php

namespace GIS\CategoryProduct\Models;

use GIS\CategoryProduct\Interfaces\SpecificationInterface;
use GIS\TraitsHelpers\Traits\ShouldSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Specification extends Model implements SpecificationInterface
{
    use ShouldSlug;
    protected $fillable = [
        "title",
        "slug",
        "type",
        "group_id",
        "in_filter",
        "numeric_sort",
    ];

    public function group(): BelongsTo
    {
        $groupModel = config("category-product.customSpecificationGroupModel") ?? SpecificationGroup::class;
        return $this->belongsTo($groupModel, "group_id");
    }

    public function values(): HasMany
    {
        $valueModelClass = config("category-product.customSpecificationValueModel") ?? SpecificationValue::class;
        return $this->hasMany($valueModelClass, "specification_id");
    }

    public function products(): HasMany
    {
        return $this->values()
            ->select("id", "value", "specification_id", "product_id")
            ->with("product:id,title,slug");
    }

    public function variationProducts(): BelongsToMany
    {
        if (config("product-variation")) {
            $modelClass = config("category-product.customProductModel") ?? Product::class;
            return $this
                ->belongsToMany(
                    $modelClass,
                    "product_variation_specification",
                    "specification_id",
                    "product_id"
                )
                ->withPivot("priority")
                ->withTimestamps();
        } else {
            return new BelongsToMany($this->newQuery(), $this, "", "", "", "", "");
        }
    }
}
