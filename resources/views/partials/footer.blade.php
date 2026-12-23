@php
    $footerText = static fn (string $key, string $default): string => st("footer.$key", $default);
    $footerMenuGroups = collect();
    $footerMenu = \App\Models\Menu::query()
        ->where('slug', 'footer-menu')
        ->where('is_active', true)
        ->first();

    if ($footerMenu) {
        $footerLocale = app()->getLocale();
        $footerMenuGroups = \App\Models\MenuItem::query()
            ->where('menu_id', $footerMenu->id)
            ->where('parent_id', -1)
            ->where('is_active', true)
            ->orderBy('sort')
            ->get()
            ->map(function (\App\Models\MenuItem $parent) use ($footerLocale): array {
                $label = $parent->getTranslation('label', $footerLocale, false)
                    ?: $parent->getTranslation('label', 'uk', false);

                return [
                    'label' => $label,
                    'items' => \App\Models\MenuItem::query()
                        ->where('menu_id', $parent->menu_id)
                        ->where('parent_id', $parent->id)
                        ->where('is_active', true)
                        ->orderBy('sort')
                        ->get()
                        ->map(fn (\App\Models\MenuItem $item): array => [
                            'label' => $item->getTranslation('label', $footerLocale, false)
                                ?: $item->getTranslation('label', 'uk', false),
                            'url' => (string) $item->url,
                        ])
                        ->all(),
                ];
            });
    }
@endphp
<footer class="mt-12 border-t border-[#E8DAD0] bg-[#F8EDE7] max-sm:mt-0">
    <div class="mx-auto flex w-full max-w-[1304px] flex-col gap-7 px-4 py-[80px] pb-7 max-sm:max-w-none max-sm:gap-[26px] max-sm:px-6 max-sm:py-12 max-sm:pb-[26px]">
        <div class="grid min-h-[283px] grid-cols-[minmax(270px,1fr)_repeat(3,minmax(210px,265px))] gap-[45px] max-lg:grid-cols-2 max-sm:min-h-0 max-sm:grid-cols-1 max-sm:gap-[22px]">
            <div>
                <a class="block h-[169px] w-[175px] max-sm:h-[72px] max-sm:w-[74px]" href="{{ route('home') }}" aria-label="Sevia">
                    <img class="block h-[169px] w-[175px] object-contain max-sm:h-[72px] max-sm:w-[74px]" src="{{ asset('vendor/frontend-sevia/images/logo.png') }}" alt="Sevia" width="175" height="169">
                </a>
                <p class="mt-2 max-w-[270px] font-cormorant text-[16.6px] italic leading-[25px] text-[#7A4751] max-sm:mt-3 max-sm:max-w-none max-sm:font-sans max-sm:text-[12px] max-sm:not-italic max-sm:leading-[18px]">{{ $footerText('description', 'Сертифікований магазин нішевих та люксових парфумів на розпив в Україні.') }}</p>
                <a class="mt-2 inline-block font-cormorant text-[22px] font-bold leading-[28px] text-[#5B2730] max-sm:mt-3 max-sm:text-[24px] max-sm:leading-8" href="tel:{{ $contactPhoneNumber }}">{{ $contactPhone }}</a>
            </div>

            @foreach ($footerMenuGroups as $footerGroup)
                <nav class="flex flex-col items-start gap-[7.2px] text-[16px] font-light leading-[20px] tracking-[0.56px] text-[#7A4751] max-sm:gap-[9px] max-sm:text-[12.5px] max-sm:font-normal max-sm:leading-[15px] max-sm:tracking-normal" aria-label="{{ $footerGroup['label'] }}">
                    <h2 class="mb-[15px] font-cormorant text-[24px] font-medium leading-[25px] tracking-normal text-[#5B2730] max-sm:mb-0 max-sm:text-[18px] max-sm:leading-[22px]">{{ $footerGroup['label'] }}</h2>
                    @foreach ($footerGroup['items'] as $footerItem)
                        <a class="hover:text-[#5B2730]" href="{{ $footerItem['url'] }}" @if (str_starts_with($footerItem['url'], 'http://') || str_starts_with($footerItem['url'], 'https://')) target="_blank" rel="noopener" @endif>{{ $footerItem['label'] }}</a>
                    @endforeach
                </nav>
            @endforeach
        </div>

        <div class="hidden h-px w-full bg-[#E8DAD0] max-sm:block"></div>

        <nav class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-[#7A4751]" aria-label="Правова інформація">
            <a class="underline hover:text-[#5B2730]" href="{{ route('legal.offer', [], false) }}">Договір публічної оферти</a>
            <a class="underline hover:text-[#5B2730]" href="{{ route('legal.privacy', [], false) }}">Політика конфіденційності</a>
        </nav>

        <div class="flex items-center justify-between gap-8 text-[11px] uppercase leading-[17px] tracking-[1.98px] text-[#A98088] max-lg:flex-col max-lg:items-start max-lg:gap-2.5 max-sm:gap-1 max-sm:text-[10px] max-sm:leading-3 max-sm:tracking-[0.6px]">
            <span>© 2026 Sevia · {{ $footerText('rights', 'Всі права захищені') }}</span>
            <span>Designed by Mariia Kunda</span>
        </div>
    </div>
</footer>
