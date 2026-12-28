@php
    $emailText = static fn (string $key, string $default): string => st("emails.$key", $default);
    $order->items->loadMissing('product.parent');
    $number = $order->number ?? $order->id;
    $name = trim((string) $order->clients?->name);
    $details = route('account.orders.show', ['order' => $order->id]);
    $money = fn ($value) => number_format((float) $value, 0, ',', ' ') . ' грн';
    $payment = $order->payment instanceof \App\Enums\PaymentMethodEnum
        ? $order->payment
        : \App\Enums\PaymentMethodEnum::tryFrom((int) ($order->payment ?? 0));
    $deliveryTitle = $order->self_pickup
        ? $emailText('pickup', 'Шоу-рум Sevia, самовивіз')
        : match ((string) ($order->nova_delivery_type ?? 'warehouse')) {
            'postomat' => $emailText('postomat', 'Нова Пошта, поштомат'),
            'courier' => $emailText('courier', 'Курʼєр Нової Пошти'),
            default => $emailText('warehouse', 'Нова Пошта, відділення'),
        };
    $deliveryPlace = $order->self_pickup
        ? $emailText('pickup_address', 'вул. Михайла Максимовича 32 Б, Київ')
        : trim(implode(', ', array_filter([$order->nova_city, $order->nova_city_details, $order->nova_warehouse])));
    $status = $order->status instanceof \App\Enums\OrderStatus ? $order->status->getLabel() : (string) $order->status;
@endphp
<!doctype html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Sevia · Замовлення №{{ $number }}</title>
</head>
<body style="margin:0;background:#f8f3ef;color:#43242b;font:15px/1.55 Arial,sans-serif">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f8f3ef">
<tr><td align="center">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#fff">
    <tr><td align="center" style="padding:22px 0 16px;background:#fffaf7">
        <a href="{{ url('/') }}"><img src="{{ asset('vendor/frontend-sevia/images/logo.png') }}" width="118" alt="Sevia" style="display:block;border:0;color:#5b2730"></a>
    </td></tr>
    <tr><td align="center" style="background:#562631;padding:14px 4px;font-size:13px">
        <a style="color:#fff;text-decoration:none" href="{{ route('account.orders') }}">Мої замовлення</a>
        <span style="color:#d9b3ad">&nbsp; · &nbsp;</span>
        <a style="color:#fff;text-decoration:none" href="{{ route('account.profile') }}">Особистий кабінет</a>
    </td></tr>
    <tr><td align="center" style="padding:32px 6% 22px">
        <h1 style="margin:0 0 12px;font:normal 29px/1.2 Georgia,serif;color:#5b2730">Вітаємо{{ $name !== '' ? ', '.$name : '' }}!</h1>
        Дякуємо за замовлення в Sevia.<br>
        @if ($order->paid_at && $payment === \App\Enums\PaymentMethodEnum::LIQPAY)
            Оплату через LiqPay отримано.
        @endif
    </td></tr>
    <tr><td style="padding:0 6% 28px">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;color:#5b2730">
            @foreach (['Замовлення' => '№'.$number, 'Статус' => $status, 'Доставка' => $deliveryTitle, 'Оплата' => $payment?->label('uk')] as $label => $value)
                @if (filled($value))
                    <tr><td style="padding:9px 8px 9px 0;border-bottom:1px solid #efdfda">{{ $label }}</td>
                    <td align="right" style="padding:9px 0;border-bottom:1px solid #efdfda"><strong>{{ $value }}</strong></td></tr>
                @endif
            @endforeach
        </table>
        @if ($deliveryPlace !== '')
            <p style="font-size:14px;margin:14px 0 0">{{ $deliveryPlace }}</p>
        @endif
        @if (!$order->self_pickup && $order->shipping_method === 'nova_post' && $order->shipping_price > 0)
            <p style="font-size:13px;color:#80565b">Доставку ви оплачуєте окремо Новій пошті за тарифами перевізника.</p>
        @endif
        <a href="{{ $details }}" style="display:block;margin-top:24px;padding:15px 6px;text-align:center;background:#562631;color:white;text-decoration:none;font-weight:bold">Переглянути замовлення</a>
    </td></tr>
    <tr><td style="padding:24px 6%;background:#fcf5f1">
        <h2 style="margin:0 0 12px;font:normal 23px Georgia,serif">Ваше замовлення</h2>
        <table width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;color:#43242b">
            @foreach ($order->items as $item)
                @php
                    $product = $item->product;
                    $root = $product?->parent ?? $product;
                    $isBottle = data_get($item->meta, 'line_type') === 'bottle';
                    $title = ($isBottle ? data_get($item->meta, 'bottle_title') : null)
                        ?: ($product?->display_title ?: '�����');
                    if ($box = data_get($item->meta, 'discovery_box')) {
                        $title .= ' + '.$box['label'].' ('.$money($box['paid']).')';
                    }
                    $link = ! $isBottle && $root?->slug
                        ? route('product.show', ['product' => $root->slug])
                        : route('catalog.index');
                    $image = $product?->main_image_small ?: $root?->main_image_small
                        ?: $product?->main_image ?: $root?->main_image;
                    if ($image) {
                        $image = asset(str_starts_with($image, '/') || preg_match('~^https?://~i', $image)
                            ? $image : 'storage/'.$image);
                    }
                @endphp
                <tr>
                    <td width="52" valign="middle" style="padding:6px 8px 6px 0">
                        @if ($image)
                            <a href="{{ $link }}"><img src="{{ $image }}" width="44" alt="{{ $title }}" style="display:block;width:44px;height:auto;border:0"></a>
                        @endif
                    </td>
                    <td style="padding:10px 0"><a href="{{ $link }}" style="color:#43242b;text-decoration:underline">{{ $title }}</a></td>
                    <td align="right" style="padding:10px;white-space:nowrap">× {{ (int) $item->qty }}</td>
                    <td align="right" style="white-space:nowrap">{{ $money($item->qty * $item->unit_price) }}</td>
                </tr>
            @endforeach
            @if ($order->discount_total > 0)
                <tr><td colspan="3">Знижка</td><td align="right">−{{ $money($order->discount_total) }}</td></tr>
            @endif
            <tr><td colspan="3" style="border-top:1px solid #d9b3ad;padding-top:14px"><strong>Разом</strong></td>
                <td align="right" style="border-top:1px solid #d9b3ad;padding-top:14px;white-space:nowrap"><strong>{{ $money($order->grand_total) }}</strong></td></tr>
        </table>
    </td></tr>
    <tr><td align="center" style="padding:24px;color:#795158;font:italic 18px Georgia,serif">З турботою, команда Sevia</td></tr>
</table>
</td></tr></table>
</body>
</html>
