@php
    $noGroup = $specificationData["noGroup"];
    $groups = $specificationData["groups"]
@endphp
@if (! empty($noGroup) || ! empty($groups))
    <div class="space-y-indent"
         x-data
         x-ref="specificationCoverBlock"
         x-on:move-to-specification.window="$refs.specificationCoverBlock.scrollIntoView({ behavior: 'smooth' })">
        <x-tt::h3>Характеристики</x-tt::h3>

        <div class="flex flex-col gap-y-indent">
            @if (! empty($noGroup))
                <div class="space-y-indent-half">
                    @foreach($noGroup as $item)
                        <x-cp::product.specification-value :value="$item" />
                    @endforeach
                </div>
            @endif
            @if (! empty($groups))
                @foreach($groups as $group)
                    <x-tt::h4>{{ $group->title }}</x-tt::h4>
                    <div class="space-y-indent-half">
                        @foreach($group->items as $item)
                            <x-cp::product.specification-value :value="$item" />
                        @endforeach
                    </div>
                @endforeach
            @endif
        </div>
    </div>
@endif
