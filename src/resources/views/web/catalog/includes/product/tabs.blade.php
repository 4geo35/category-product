<div class="container mt-indent"
     x-data="{ show: 'description' }"
     x-ref="coverContainer"
     x-on:tab-description.window="show = 'description'; $refs.coverContainer.scrollIntoView({ behavior: 'smooth' })"
     x-on:tab-specifications.window="show = 'specifications'; $refs.coverContainer.scrollIntoView({ behavior: 'smooth' })"
     x-on:tab-collections.window="show = 'collections'; $refs.coverContainer.scrollIntoView({ behavior: 'smooth' })">
    <div class="row my-indent-double py-indent border-y border-stroke">
        <div class="col w-full lg:w-1/4 mb-indent">
            <x-tt::tabs class="flex justify-start items-center lg:block space-x-indent-half lg:space-x-0 lg:space-y-indent-half">
                <x-tt::tabs.item name="description" active="btn-primary" passive="btn-outline-primary"
                                 class="w-full btn cursor-pointer">
                    Описание
                </x-tt::tabs.item>
                <x-tt::tabs.item name="specifications" active="btn-primary" passive="btn-outline-primary"
                                 class="w-full btn cursor-pointer">
                    Характеристики
                </x-tt::tabs.item>
                @includeIf("pct::web.product-collections.collection-tab")
            </x-tt::tabs>
        </div>
        <div class="col w-full lg:w-3/4 xl:w-2/3 2xl:w-7/12 mx-auto">
            @include("cp::web.catalog.includes.product.description")
            @include("cp::web.catalog.includes.product.specification")
            @includeIf("pct::web.product-collections.tab-content")
        </div>
    </div>
</div>
