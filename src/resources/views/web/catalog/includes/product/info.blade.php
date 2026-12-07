<div class="container mt-indent">
    <div class="space-y-indent-double w-full xl:w-2/3">
        @include("cp::web.catalog.includes.product.description")
        @include("cp::web.catalog.includes.product.specification")
        @includeIf("pct::web.product-collections.list")
    </div>
</div>
