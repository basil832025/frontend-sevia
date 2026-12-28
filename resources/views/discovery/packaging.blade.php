<dialog data-packaging class="m-auto w-[94%] max-w-[700px] border-0 bg-[#FFF8F4] p-5 text-[#5B2730] backdrop:bg-black/40 sm:p-8">
    <form data-box-form>
        <div class="flex items-center justify-between">
            <h2 class="font-cormorant text-[32px]">Оберіть пакування</h2>
            <button type="button" data-box-close aria-label="Закрити" class="p-2 text-2xl">×</button>
        </div>
        <div class="my-5 grid gap-4 sm:grid-cols-2">
            @foreach (collect($boxes)->groupBy('name', true) as $name => $options)
                @php($box = $options->first())
                <article class="flex flex-col border border-[#E8DAD0] bg-white p-3 has-[:checked]:border-[#5B2730]">
                    <a href="{{ $box['image'] }}" target="_blank" rel="noopener" data-preview>
                        <img class="aspect-square w-full object-contain" src="{{ $box['image'] }}" alt="{{ $name }}">
                    </a>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($box['gallery'] as $photo)
                            <a href="{{ $photo }}" target="_blank" rel="noopener"><img class="size-12 object-contain" src="{{ $photo }}" alt="{{ $name }}"></a>
                        @endforeach
                    </div>
                    <h3 class="my-2 font-cormorant text-2xl">{{ $name }} · +{{ \App\Services\Discovery::price($box['price'], $rules['discount_box'] ? $rules['discount'] : 0) }} ₴</h3>
                    {{-- The first paragraph is the short description for the selection card. --}}
                    <p class="text-[13px] leading-[19px]">{{ preg_split('/\R\h*\R/u', trim($box['description']), 2)[0] }}</p>
                    <div class="mt-auto flex flex-wrap gap-3 text-sm">
                        @foreach ($options as $key => $option)
                            <label class="flex cursor-pointer items-center gap-2 py-3">
                                <input type="radio" required name="packaging" value="{{ $key }}" data-photo="{{ $option['image'] }}"
                                    data-price="{{ \App\Services\Discovery::price($option['price'], $rules['discount_box'] ? $rules['discount'] : 0) }}"
                                    @checked($option['default'] && $loop->first)>
                                {{ $option['color'] ?: 'Обрати' }}
                            </label>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>
        @unless ($rules['required'])
            <label><input type="radio" name="packaging" value="" data-price="0"> Без коробки</label>
        @endunless
        <p class="my-3" data-box-summary aria-live="polite"></p>
        <button class="w-full bg-[#5B2730] p-4 uppercase text-white disabled:opacity-50" type="submit">Додати до кошика</button>
    </form>
</dialog>
