<x-mail::message>
# {{ $type === 'product' ? 'Новий відгук про товар' : 'Новий відгук про магазин Sevia' }}

Відгук очікує на модерацію.

@php
    $product = $type === 'product' ? $review->product : null;
    $product = $product?->parent ?? $product;
    $title = $product?->display_name ?? $product?->displayName ?? $product?->title;
    if (is_array($title)) {
        $title = $title[app()->getLocale()] ?? reset($title);
    }
@endphp
@if ($title)
**Товар:** {{ $title }}
@endif

**Автор:** {{ $review->name ?? $review->author_name ?? '—' }}

**Email:** {{ $review->email ?? '—' }}

**Оцінка:** {{ $review->rating ?? '—' }}

{{ $review->content ?? $review->text ?? '—' }}

@if (filled($moderationUrl))
<x-mail::button :url="$moderationUrl">
Перейти до модерації
</x-mail::button>
@endif
</x-mail::message>
