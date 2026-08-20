<div class="card">
    <div class="card-header">
        <h2 class="font-medium text-2xl text-nowrap mr-indent-half">
            Значения в товарах
        </h2>
    </div>
    <div class="card-body">
        <div class="space-y-indent-xs">
            @foreach($values as $item)
                <div class="flex items-start justify-between space-x-indent-half">
                    <a href="{{ route('admin.products.show', ['product' => $item->product]) }}"
                       class="text-primary hover:text-primary-hover">
                        {{ $item->product->title }}
                    </a>
                    <span>{{ $item->value }}</span>
                </div>
            @endforeach
        </div>
        <div class="flex items-center justify-between mt-indent-half">
            <div>{{ __("Total") }}: {{ $values->total() }}</div>
            {{ $values->links("tt::pagination.live") }}
        </div>
    </div>
</div>
