<?php

namespace GIS\CategoryProduct\Observers;

use GIS\CategoryProduct\Facades\CategoryActions;
use GIS\CategoryProduct\Facades\ProductActions;
use GIS\CategoryProduct\Interfaces\ProductInterface;
use GIS\ProductVariation\Facades\ProductVariationActions;
use GIS\ProductVariation\Interfaces\OrderItemInterface;
use Illuminate\Support\Facades\Log;

class ProductObserver
{
    public function created(ProductInterface $product): void
    {
        $this->forgetCategoryCache($product);
    }

    public function updated(ProductInterface $product): void
    {
        if (
            $product->wasChanged("category_id") &&
            ! $product->category->published_at
        ) {
            $product->published_at = null;
            $product->saveQuietly();
        }

        ProductActions::forgetTeaserData($product->id);
        if ($product->wasChanged("published_at")) {
            $this->forgetCategoryCache($product);
        }
    }

    public function deleting(ProductInterface $product): void
    {
        foreach ($product->specifications as $specification) {
            try {
                $specification->delete();
            } catch (\Exception $e) { Log::error($e->getMessage()); }
        }

        if (config("product-variation")) {
            foreach ($product->variations as $variation) {
                try {
                    $variation->delete();
                } catch (\Exception $e) { Log::error($e->getMessage()); }
            }

            foreach ($product->items as $item) {
                /**
                 * @var OrderItemInterface $item
                 */
                $item->product()->dissociate();
                try {
                    $item->save();
                } catch (\Exception $e) { Log::error($e->getMessage()); }
            }
        }
    }

    public function deleted(ProductInterface $product): void
    {
        try {
            ProductActions::forgetTeaserData($product->id);
        } catch (\Exception $e) { Log::error($e->getMessage()); }
        $this->forgetCategoryCache($product);

        if (config("product-collection")) {
            try {
                $product->collections()->detach();
            } catch (\Exception $e) { Log::error($e->getMessage()); }
            try {
                $product->collectionIncludes()->detach();
            } catch (\Exception $e) { Log::error($e->getMessage()); }
        }
    }

    protected function forgetCategoryCache(ProductInterface $product): void
    {
        $category = $product->category;
        if (!$category) {
            Log::error("Couldn't find the category {$product->category_id}, for product {$product->title} ({$product->id})");
            return;
        }
        try {
            ProductActions::forgetSpecificationValues($category);
        } catch (\Exception $e) { Log::error($e->getMessage()); }
        try {
            CategoryActions::forgetProductIds($category);
        } catch (\Exception $e) { Log::error($e->getMessage()); }

        if (config("product-variation")) {
            try {
                ProductVariationActions::forgetPricesForCategory($category);
            } catch (\Exception $e) { Log::error($e->getMessage()); }
        }
    }
}
