<?php

namespace Basil832025\FrontendSevia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Shop\Product;
use App\Services\SeviaBottles;
use App\Services\CartService;
use App\Services\Discovery;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SeviaCartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function page()
    {
        $info = $this->cart->info();

        return view('front.sevia::cart.index', [
            'items' => $info['items'] ?? [],
            'qty' => (int) ($info['qty'] ?? 0),
            'total' => (float) ($info['total'] ?? $info['total_price'] ?? 0),
            'bottles' => $this->bottles(),
        ]);
    }

    public function add(Request $request)
    {
        $productId = (int) $request->input('product_id', $request->input('product', 0));

        if ($productId <= 0) {
            return response()->json([
                'ok' => false,
                'message' => 'Не передано товар.',
            ], 422);
        }

        $qty = max(1, (int) $request->input('qty', 1));
        $price = $request->has('price') ? (float) $request->input('price') : null;
        $meta = is_array($request->input('meta')) ? $request->input('meta') : [];
        $this->rejectDiscoveryMeta($meta);

        return response()->json($this->cart->add($productId, $qty, $price, $meta));
    }

    public function quantity(Request $request)
    {
        $productId = (int) $request->input('product_id', 0);

        if ($productId <= 0) {
            return $this->cartResponse($request, [
                'ok' => false,
                'message' => 'Не передано товар.',
            ], 422);
        }

        $price = $request->has('price') ? (float) $request->input('price') : null;
        $meta = is_array($request->input('meta')) ? $request->input('meta') : [];
        $this->rejectDiscoveryMeta($meta);

        if ($request->has('qty')) {
            $payload = $this->cart->setQty($productId, (int) $request->input('qty'), $price, $meta);
        } else {
            $payload = $this->cart->changeQty($productId, (int) $request->input('delta', 0), $price, $meta);
        }

        return $this->cartResponse($request, $payload);
    }

    public function remove(Request $request)
    {
        $productId = (int) $request->input('product_id', 0);

        if ($productId <= 0) {
            return $this->cartResponse($request, [
                'ok' => false,
                'message' => 'Не передано товар.',
            ], 422);
        }

        $meta = is_array($request->input('meta')) ? $request->input('meta') : [];
        $this->rejectDiscoveryMeta($meta);

        return $this->cartResponse($request, $this->cart->remove($productId, $meta));
    }

    private function rejectDiscoveryMeta(array $meta): void
    {
        foreach (array_keys($meta) as $key) {
            abort_if(str_starts_with($key, 'discovery_') && (Discovery::enabled()
                || ! in_array($key, ['discovery_53', 'discovery_set_id', 'discovery_original_price'], true)), 422);
        }
    }

    public function saveSet(Request $request, SeviaCatalogController $catalog)
    {
        abort_unless(Discovery::enabled() && Discovery::available(), 404);
        $s = Discovery::settings();
        $input = $request->validate([
            'ids' => ['required', 'array', 'size:'.$s['size']],
            'ids.*' => ['required', 'integer', 'min:1'],
            'edit' => ['nullable', 'string', 'max:120'],
            'box' => [$s['required'] ? 'required' : 'nullable', 'string', 'max:60'],
        ]);
        return response()->json($this->storeDiscovery($catalog, $input));
    }

    public function storeDiscovery(SeviaCatalogController $catalog, array $input, int $quantity = 1): array
    {
        $s = Discovery::settings();
        abort_unless(Discovery::enabled() && Discovery::available() && count($input['ids']) === (int) $s['size'], 422);
        $key = $input['box'] ?? null;
        $box = $key ? (Discovery::boxes()[$key] ?? null) : null;
        abort_if(($s['required'] || $key !== null) && ! $box, 422, 'Оберіть доступну коробку.');
        $ids = array_values($input['ids']);
        $cards = $catalog->discoveryCards($ids);
        $byVariant = $cards->keyBy('cart_product_id');
        $items = collect($ids)->map(fn ($id) => $byVariant->get($id));
        abort_if($items->containsStrict(null), 422, 'Склад сету змінився. Перевірте вибрані аромати.');
        abort_if(! $s['duplicates'] && $items->unique('id')->count() !== count($ids), 422, 'Оберіть різні аромати.');
        $edit = $input['edit'] ?? null;
        $old = collect($this->cart->info()['items'] ?? [])->filter(fn ($row) => $edit
            && data_get($row, 'meta.discovery_53') && data_get($row, 'meta.discovery_set_id') === $edit);
        abort_if($edit && $old->isEmpty(), 422, 'Сет уже видалено.');
        $qty = max(1, (int) ($old->min('qty') ?? $quantity));
        $id = $edit ?: (string) Str::uuid();
        \Illuminate\Support\Facades\DB::transaction(function () use ($items, $old, $qty, $id, $s, $box, $key) {
            foreach ($old as $row) {
                $this->cart->setQty($row['product_id'], 0, null, $row['meta']);
            }
            foreach ($items as $i => $card) {
                $meta = [
                    'cart_label' => $card['cart_label'], 'volume' => $card['discovery_volume']['label'],
                    'brand' => $card['brand'], 'name' => $card['name'], 'notes' => $card['notes'],
                    'discovery_53' => true, 'discovery_set_id' => $id, 'discovery_slot' => $i + 1,
                    'discovery_root' => $card['id'], 'discovery_original_price' => round($card['price'], 2),
                    'discovery_discount' => (float) $s['discount'], 'discount_box' => (bool) $s['discount_box'],
                    'discovery_stack' => (bool) $s['stack'], 'discovery_duplicates' => (bool) $s['duplicates'],
                ];
                if ($i === 0 && $box) {
                    $meta = Discovery::package($meta, $box + ['key' => $key]);
                }
                $price = Discovery::price($meta['discovery_original_price'], $s['discount'])
                    + data_get($meta, 'discovery_box.paid', 0);
                $this->cart->setQty($card['cart_product_id'], $qty, $price, $meta);
            }
        });

        return $this->cart->info();
    }

    public function discoverySetQuantity(Request $request)
    {
        $setId = trim((string) $request->input('discovery_set_id', ''));
        $delta = (int) $request->input('delta', 0);

        if ($setId === '' || $delta === 0) {
            return $this->cartResponse($request, ['ok' => false, 'message' => 'Не передано сет.'], 422);
        }

        $items = collect($this->cart->info()['items'] ?? [])
            ->filter(fn (array $item): bool => (string) data_get($item, 'meta.discovery_set_id') === $setId)
            ->values();

        if ($items->isEmpty()) {
            return $this->cartResponse($request, ['ok' => false, 'message' => 'Сет не знайдено.'], 404);
        }

        $currentQty = max(1, (int) $items->min('qty'));
        $nextQty = max(0, $currentQty + $delta);

        foreach ($items as $item) {
            $meta = is_array($item['meta'] ?? null) ? $item['meta'] : [];
            $this->cart->setQty((int) $item['product_id'], $nextQty, (float) ($item['price'] ?? 0), $meta);
        }

        return $this->cartResponse($request, $this->cart->info());
    }

    public function removeDiscoverySet(Request $request)
    {
        $setId = trim((string) $request->input('discovery_set_id', ''));

        if ($setId === '') {
            return $this->cartResponse($request, ['ok' => false, 'message' => 'Не передано сет.'], 422);
        }

        collect($this->cart->info()['items'] ?? [])
            ->filter(fn (array $item): bool => (string) data_get($item, 'meta.discovery_set_id') === $setId)
            ->each(function (array $item): void {
                $meta = is_array($item['meta'] ?? null) ? $item['meta'] : [];
                $this->cart->remove((int) $item['product_id'], $meta, true);
            });

        return $this->cartResponse($request, $this->cart->info());
    }

    public function info()
    {
        return response()->json($this->cart->info());
    }

    private function cartResponse(Request $request, array $payload, int $status = 200)
    {
        if ($request->expectsJson()) {
            return response()->json($payload, $status);
        }

        return redirect()->route('cart.page');
    }

    private function bottles(): array
    {
        $locale = app()->getLocale();

        return collect(SeviaBottles::products())
            ->map(fn (Product $product): array => [
                'id' => (int) $product->id,
                'title' => $this->label($product, 'title', $locale) ?: 'Флакон',
                'description' => Str::limit($this->cleanText($this->label($product, 'description', $locale)), 60, ''),
                'price' => (float) ($product->price ?? 0),
                'image' => $this->thumbnailUrl($product),
            ])
            ->values()
            ->all();
    }

    private function thumbnailUrl(Product $product): ?string
    {
        if (! empty($product->main_image_small)) {
            return $this->storageUrl((string) $product->main_image_small);
        }

        if (method_exists($product, 'getFirstMediaUrl')) {
            $thumb = $product->getFirstMediaUrl('images', 'thumb');

            if ($thumb !== '') {
                return $thumb;
            }
        }

        return $product->main_image_url ?: $product->image_url;
    }

    private function storageUrl(string $path): string
    {
        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return asset('storage/' . ltrim($path, '/'));
    }

    private function cleanText(string $value): string
    {
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/[\x{00A0}\x{200B}\x{200C}\x{200D}\x{FEFF}]+/u', ' ', $value) ?? $value;
        $value = preg_replace('/[•·|]+/u', ' ', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value, " \t\n\r\0\x0B-–—,.;:");
    }

    private function label($model, string $field, string $locale): string
    {
        if (method_exists($model, 'getTranslation')) {
            foreach ([$locale, 'uk', 'ru', 'en'] as $candidate) {
                $value = $model->getTranslation($field, $candidate, false);

                if (is_string($value) && trim($value) !== '') {
                    return trim(strip_tags($value));
                }
            }
        }

        $value = $model->{$field} ?? '';

        if (is_array($value)) {
            foreach ([$locale, 'uk', 'ru', 'en'] as $candidate) {
                if (! empty($value[$candidate]) && is_string($value[$candidate])) {
                    return trim(strip_tags($value[$candidate]));
                }
            }

            return '';
        }

        return is_string($value) ? trim(strip_tags($value)) : '';
    }
}
