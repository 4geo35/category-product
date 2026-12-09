@if (! empty($product->description))
    <div class="space-y-indent"
         x-data
         x-ref="descriptionCoverBlock"
         x-on:move-to-description.window="$refs.descriptionCoverBlock.scrollIntoView({ behavior: 'smooth' })">
        <x-tt::h3>Описание</x-tt::h3>

        <div class="prose max-w-none">
            {!! \Illuminate\Support\Str::markdown($product->description) !!}
        </div>
    </div>
@endif
