<?php

namespace App\Http\Controllers;

use App\Http\Requests\WhatsAppCartCheckoutRequest;
use App\Models\Listing;
use App\Models\Shop;
use App\Services\Checkout\AedAmount;
use App\Services\Checkout\WhatsAppCartCheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WebWhatsAppCartCheckoutController extends Controller
{
    private const METHODS = [
        'Standard Shipping',
        'Express Shipping',
        'Free Shipping',
        'Pickup',
    ];

    public function create(Request $request, Shop $shop): View|RedirectResponse
    {
        $shop = Shop::publicCatalog()->whereKey($shop->id)->firstOrFail();

        abort_unless(
            (bool) $shop->allow_whatsapp && trim((string) $shop->whatsapp) !== '',
            404
        );

        $cart = $request->user()->cart()->first();

        $cartItems = $cart
            ? $cart->items()->where('shop_id', $shop->id)->orderBy('id')->get()
            : collect();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.index')->withErrors([
                'cart' => app()->getLocale() === 'ar'
                    ? 'لا توجد منتجات لهذا المتجر في سلتك.'
                    : 'There are no items from this store in your basket.',
            ]);
        }

        $listings = Listing::active()
            ->where('shop_id', $shop->id)
            ->whereIn('id', $cartItems->pluck('listing_id'))
            ->get()
            ->keyBy('id');

        $isArabic = app()->getLocale() === 'ar';
        $items = [];
        $subtotalFils = 0;
        $needsAddress = false;
        $needsShippingFeeConfirmation = false;

        foreach ($cartItems as $cartItem) {
            $listing = $listings->get($cartItem->listing_id);
            $quantity = (int) $cartItem->quantity;

            if (
                ! $listing
                || $listing->currency !== 'AED'
                || $quantity < 1
                || $quantity > 99
                || $quantity > (int) $listing->quantity
            ) {
                return redirect()->route('cart.index')->withErrors([
                    'cart' => $isArabic
                        ? 'أحد المنتجات لم يعد متاحاً بالكمية المطلوبة. حدّث السلة.'
                        : 'An item is no longer available in the requested quantity. Refresh your basket.',
                ]);
            }

            $method = trim((string) $listing->shipping_method);

            if (! in_array($method, self::METHODS, true)) {
                return redirect()->route('cart.index')->withErrors([
                    'cart' => $isArabic
                        ? 'طريقة الشحن المحددة لأحد المنتجات غير متاحة في طلب WhatsApp.'
                        : 'A selected item has a shipping method that is not available for WhatsApp requests.',
                ]);
            }

            try {
                $unitFils = AedAmount::fils($listing->getRawOriginal('price'));
            } catch (ValidationException) {
                return redirect()->route('cart.index')->withErrors([
                    'cart' => $isArabic
                        ? 'سعر أحد المنتجات غير صالح.'
                        : 'An item has an invalid price.',
                ]);
            }

            if ($unitFils < 1) {
                return redirect()->route('cart.index')->withErrors([
                    'cart' => $isArabic
                        ? 'سعر أحد المنتجات غير صالح.'
                        : 'An item has an invalid price.',
                ]);
            }

            $lineFils = $unitFils * $quantity;
            $subtotalFils += $lineFils;

            $needsAddress = $needsAddress || $method !== 'Pickup';
            $needsShippingFeeConfirmation = $needsShippingFeeConfirmation
                || in_array($method, ['Standard Shipping', 'Express Shipping'], true);

            $title = $isArabic && trim((string) $listing->title_ar) !== ''
                ? $listing->title_ar
                : $listing->title;

            $items[] = [
                'title' => $title,
                'quantity' => $quantity,
                'unit_price' => AedAmount::decimal($unitFils),
                'line_total' => AedAmount::decimal($lineFils),
                'shipping_method' => $method,
                'shipping_label' => $this->shippingLabel($method, $isArabic),
                'delivery_label' => $listing->delivery_days === null
                    ? ($isArabic ? 'تؤكد المدة مع المتجر' : 'Timing to be confirmed')
                    : ($isArabic
                        ? (int) $listing->delivery_days.' أيام'
                        : (int) $listing->delivery_days.' days'),
            ];
        }

        return view('cart.whatsapp-checkout', [
            'shop' => $shop,
            'items' => $items,
            'subtotal' => AedAmount::decimal($subtotalFils),
            'needsAddress' => $needsAddress,
            'needsShippingFeeConfirmation' => $needsShippingFeeConfirmation,
        ]);
    }

    public function store(
        WhatsAppCartCheckoutRequest $request,
        Shop $shop,
        WhatsAppCartCheckoutService $checkout
    ): RedirectResponse {
        $data = $request->validated();

        // The route-bound shop is authoritative; never trust a submitted shop ID.
        $data['shop_id'] = (int) $shop->id;

        $result = $checkout->prepare($request->user(), $data);

        // Fixed HTTPS WhatsApp host; the server supplies only a normalized phone.
        $url = 'https://wa.me/'
            .$result['whatsapp_number']
            .'?text='
            .rawurlencode($result['message']);

        $response = redirect()->away($url);
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    private function shippingLabel(string $method, bool $isArabic): string
    {
        if (! $isArabic) {
            return $method;
        }

        return match ($method) {
            'Standard Shipping' => 'الشحن العادي',
            'Express Shipping' => 'الشحن السريع',
            'Free Shipping' => 'شحن مجاني',
            'Pickup' => 'استلام من المتجر',
            default => $method,
        };
    }
}
