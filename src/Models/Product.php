<?php

namespace GIS\CategoryProduct\Models;

use GIS\CategoryProduct\Facades\ProductActions;
use GIS\CategoryProduct\Interfaces\ProductInterface;
use GIS\Fileable\Traits\ShouldGallery;
use GIS\Metable\Traits\ShouldMeta;
use GIS\ProductCollection\Models\ProductCollection;
use GIS\ProductVariation\Models\OrderItem;
use GIS\ProductVariation\Models\ProductVariation;
use GIS\TraitsHelpers\Traits\ShouldHumanDate;
use GIS\TraitsHelpers\Traits\ShouldHumanPublishDate;
use GIS\TraitsHelpers\Traits\ShouldMarkdown;
use GIS\TraitsHelpers\Traits\ShouldSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model implements ProductInterface
{
    use ShouldSlug, ShouldGallery, ShouldMeta, ShouldHumanDate, ShouldHumanPublishDate, ShouldMarkdown;

    protected $fillable = [
        "title",
        "slug",
        "short",
        "description",
        "published_at",
    ];

    public function category(): BelongsTo
    {
        $categoryClass = config("category-product.customCategoryModel") ?? Category::class;
        return $this->belongsTo($categoryClass, "category_id");
    }

    public function specifications(): HasMany
    {
        $modelClass = config("category-product.customSpecificationValueModel") ?? SpecificationValue::class;
        return $this->hasMany($modelClass, "product_id");
    }

    public function variations(): HasMany
    {
        if (config("product-variation")) {
            $variationModelClass = config("product-variation.customVariationModel") ?? ProductVariation::class;
            return $this->hasMany($variationModelClass, "product_id");
        } else {
            return new HasMany($this->newQuery(), $this, "", "");
        }
    }

    public function orderedVariations(): HasMany
    {
        if (config("product-variation")) {
            return $this->variations()->whereNotNull("published_at")->orderBy("price");
        } else {
            return new HasMany($this->newQuery(), $this, "", "");
        }
    }

    public function variationSpecifications(): BelongsToMany
    {
        if (config("product-variation")) {
            $modelClass = config("category-product.customSpecificationModel") ?? Specification::class;
            return $this
                ->belongsToMany(
                    $modelClass,
                    "product_variation_specification",
                    "product_id",
                    "specification_id"
                )
                ->withPivot("priority")
                ->withTimestamps();
        } else {
            return new BelongsToMany($this->newQuery(), $this, "", "", "", "", "");
        }
    }

    public function orderedVariationSpecifications(): BelongsToMany
    {
        if (config("product-variation")) {
            return $this->variationSpecifications()->orderByPivot("priority");
        } else {
            return new BelongsToMany($this->newQuery(), $this, "", "", "", "", "");
        }
    }

    public function items(): HasMany
    {
        if (config("product-variation")) {
            $orderItemClass = config("product-variation.customOrderItemModel") ?? OrderItem::class;
            return $this->hasMany($orderItemClass, "product_id");
        } else {
            return new HasMany($this->newQuery(), $this, "", "");
        }
    }

    public function collections(): BelongsToMany // products in ProductCollection
    {
        if (config("product-collection")) {
            $modelClass = config("product-collection.customProductCollectionModel") ?? ProductCollection::class;
            return $this
                ->belongsToMany(
                    $modelClass,
                    "product_collection_item",
                    "product_id",
                    "product_collection_id"
                )
                ->withPivot("visible", "priority")
                ->withTimestamps();
        } else {
            return new BelongsToMany($this->newQuery(), $this, "", "", "", "", "");
        }
    }

    public function orderedCollections(): BelongsToMany
    {
        return $this->collections()->orderByPivot("priority");
    }

    public function collectionIncludes(): BelongsToMany // items in ProductCollection
    {
        if (config("product-collection")) {
            $modelClass = config("product-collection.customProductCollectionModel") ?? ProductCollection::class;
            return $this
                ->belongsToMany(
                    $modelClass,
                    "collection_product_item",
                    "product_id",
                    "product_collection_id"
                )
                ->withPivot("priority")
                ->withTimestamps();
        } else {
            return new BelongsToMany($this->newQuery(), $this, "", "", "", "", "");
        }
    }

    public function getSpecificationListAttribute(): array
    {
        return ProductActions::getSpecificationList($this);
    }
}
