<x-admin-layout>
    <x-slot name="title">Просмотр характеристики</x-slot>
    <x-slot name="pageTitle">Просмотр характеристики</x-slot>

    <div class="row">
        <div class="col w-full mb-indent-half">
            <livewire:cp-admin-specification-show :$specification />
        </div>
        <div class="col w-full md:w-1/2 mb-indent-half">
            <livewire:cp-admin-specification-product-value-list :$specification />
        </div>
        @if (config("product-variation"))
            <div class="col w-full md:w-1/2 mb-indent-half">
                <livewire:pv-admin-product-specification-list-in-product :$specification />
            </div>
        @endif
    </div>
</x-admin-layout>
