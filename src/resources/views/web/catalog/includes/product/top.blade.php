<div class="container">
    <div class="row">
        <div class="col w-full lg:w-1/2 xl:w-5/12 2xl:w-1/3 mb-indent">
            @if ($images->count())
                <div id="swiperMain" class="swiper main-swiper w-full overflow-hidden mb-indent-half xl:min-h-[464px]">
                    <div class="swiper-wrapper">
                        @foreach($images as $image)
                            <div class="swiper-slide">
                                <a data-fslightbox="lightbox-{{ $product->id }}"
                                   href="{{ route('thumb-img', ['template' => 'original', 'filename' => $image->file_name]) }}">
                                    <picture>
                                        <source media="(min-width: 1024px)"
                                                srcset="{{ route('thumb-img', ['template' => "product-show", 'filename' => $image->file_name]) }}">
                                        <source media="(min-width: 480px)"
                                                srcset="{{ route('thumb-img', ['template' => "tablet-product-show", 'filename' => $image->file_name]) }}">
                                        <img src="{{ route('thumb-img', ['template' => 'mobile-product-show', 'filename' => $image->file_name]) }}"
                                             alt="" class="rounded-base">
                                    </picture>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div id="swiperThumb" class="swiper thumb-swiper w-full h-[77px] overflow-hidden relative" thumbsSlider="">
                    <div class="swiper-wrapper">
                        @foreach($images as $image)
                            <div class="swiper-slide flex items-center justify-center !w-[77px] !h-[77px] cursor-pointer">
                                <img src="{{ route('thumb-img', ['template' => 'product-show-thumb', 'filename' => $image->file_name]) }}"
                                     alt="" class="rounded-base">
                            </div>
                            @if ($loop->last)
                                <div class="swiper-slide flex items-center justify-center !w-[28px] !h-[77px] pointer-events-none">
                                </div>
                            @endif
                        @endforeach
                    </div>
                    <div class="pointer-events-none absolute inset-y-0 right-0 w-24 bg-gradient-to-l from-body-bg to-transparent z-10"></div>
                </div>
            @endif
        </div>

        <div class="col w-full lg:w-1/2 2xl:w-2/3 ml-auto">
            <div class="row">
                @includeIf("pv::web.variations.product-show-actions")
                <div class="col w-full 2xl:w-5/8 ml-auto">
                    <div class="space-y-indent-lg">
                        @includeIf("pv::web.variations.product-show-choose-variation")

                        @if ($product->short)
                            <div class="space-y-indent-half">
                                <p class="text-body/60">{{ $product->short }}</p>
                                <button type="button" x-data @click="$dispatch('move-to-description', {}, { window: true })"
                                        class="btn btn-sm space-x-indent-half text-body border-stroke bg-white hover:bg-stroke/10 transition-colors">
                                    <span>Полное описание</span> <x-tt::ico.arrow-right />
                                </button>
                            </div>
                        @endif

                        @if (count($product->specification_list))
                            <ul class="space-y-indent-half">
                                @foreach($product->specification_list as $specification)
                                    <li class="flex items-center justify-between">
                                        <div class="text-body/60">
                                            {{ $specification->title }}
                                        </div>
                                        <div class="flex-1 mx-indent-xs border-b border-stroke border-dashed">
                                        </div>
                                        <div>
                                            {{ $specification->stringValues }}
                                        </div>
                                    </li>
                                @endforeach
                                <li>
                                    <button type="button" x-data @click="$dispatch('move-to-specification', {}, { window: true })"
                                            class="btn btn-sm space-x-indent-half text-body border-stroke bg-white hover:bg-stroke/10 transition-colors">
                                        <span>Все характеристики</span> <x-tt::ico.arrow-right />
                                    </button>
                                </li>
                            </ul>
                        @endif

                        @includeIf("pct::web.product-collections.preview-list")
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include("cp::web.catalog.includes.product.swiper-script")
