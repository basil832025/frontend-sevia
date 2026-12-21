Вітаємо! Дякуємо за замовлення №{{ $order->number ?? $order->id }} в Sevia.
@if ($order->paid_at && $order->payment === \App\Enums\PaymentMethodEnum::LIQPAY)
Оплату через LiqPay отримано.
@endif
@foreach ($order->items as $item)
{{ $item->product?->display_title ?: 'Товар' }} × {{ (int) $item->qty }}
@endforeach
Разом {{ number_format($order->grand_total, 2, ',', ' ') }} грн
Переглянути замовлення {{ route('account.orders.show', ['order' => $order->id]) }}
