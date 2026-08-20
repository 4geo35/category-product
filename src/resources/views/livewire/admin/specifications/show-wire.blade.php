<div>
    <div class="card">
        <div class="card-header">
            <div class="space-y-indent-half">
                @include("cp::admin.specifications.includes.show-title")
                <x-tt::notifications.error prefix="specification-" />
                <x-tt::notifications.success prefix="specification-" />
            </div>
        </div>
        <div class="card-body">
            <div class="flex flex-col gap-indent-half">
                <div class="row">
                    <div class="col w-full xs:w-2/5 mb-indent-half xs:mb-0">
                        <h3 class="font-semibold">Адресная строка</h3>
                    </div>
                    <div class="col w-full xs:w-3/5">{{ $specification->slug }}</div>
                </div>
                <div class="row">
                    <div class="col w-full xs:w-2/5 mb-indent-half xs:mb-0">
                        <h3 class="font-semibold">В фильтре</h3>
                    </div>
                    <div class="col w-full xs:w-3/5">{{ $specification->in_filter ? "Да" : "Нет" }}</div>
                </div>
                @if ($specification->group_id)
                    <div class="row">
                        <div class="col w-full xs:w-2/5 mb-indent-half xs:mb-0">
                            <h3 class="font-semibold">Группа</h3>
                        </div>
                        <div class="col w-full xs:w-3/5">
                            <a href="{{ route('admin.specification-groups.index') }}?title={{ $specification->group->title }}"
                               class="text-info hover:text-info-hover">
                                {{ $specification->group->title }}
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @include("cp::admin.specifications.includes.table-modals")
</div>
