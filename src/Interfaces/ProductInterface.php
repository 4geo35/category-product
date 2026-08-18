<?php

namespace GIS\CategoryProduct\Interfaces;

use ArrayAccess;
use GIS\Fileable\Interfaces\ShouldGalleryInterface;
use GIS\Metable\Interfaces\ShouldMetaInterface;
use Illuminate\Contracts\Broadcasting\HasBroadcastChannel;
use Illuminate\Contracts\Queue\QueueableEntity;
use Illuminate\Contracts\Routing\UrlRoutable;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\CanBeEscapedWhenCastToString;
use Illuminate\Contracts\Support\Jsonable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use JsonSerializable;
use Stringable;

interface ProductInterface extends Arrayable, ArrayAccess, CanBeEscapedWhenCastToString,
    HasBroadcastChannel, Jsonable, JsonSerializable, QueueableEntity, Stringable, UrlRoutable,
    ShouldMetaInterface, ShouldGalleryInterface
{
    public function category(): BelongsTo;
    public function specifications(): HasMany;
    public function variations(): HasMany;
    public function orderedVariations(): HasMany;
    public function variationSpecifications(): BelongsToMany;
    public function orderedVariationSpecifications(): BelongsToMany;
    public function items(): HasMany;
    public function collections(): BelongsToMany;
    public function orderedCollections(): BelongsToMany;
    public function collectionIncludes(): BelongsToMany;
}
