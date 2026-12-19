<x-mail::message>
# Фіскальний чек

Дякуємо за покупку в Sevia!

**Замовлення:** №{{ $order->number ?? $order->id }}

@if (filled($cashalotLog->num_fiscal))
**Фіскальний номер:** {{ $cashalotLog->num_fiscal }}
@endif

@if (filled($cashalotLog->receipt_url))
<x-mail::button :url="$cashalotLog->receipt_url">
Відкрити фіскальний чек
</x-mail::button>

Якщо кнопка не працює, відкрийте посилання:

{{ $cashalotLog->receipt_url }}
@endif

З повагою, команда Sevia
</x-mail::message>
