<?php

namespace App\Services\Checkout;

use App\Models\Cart;
use App\Models\Listing;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class WhatsAppCartCheckoutService
{
    /**
     * Shipping methods supported by this independent inquiry flow.
     * Do not change the platform-wide ShippingMethod constants.
     */
    private const METHODS = [
        'Standard Shipping',
        'Express Shipping',
        'Free Shipping',
        'Pickup',
    ];

    private const EMIRATES = [
        'abu_dhabi' => ['Abu Dhabi', 'أبوظبي'],
        'dubai' => ['Dubai', 'دبي'],
        'sharjah' => ['Sharjah', 'الشارقة'],
        'ajman' => ['Ajman', 'عجمان'],
        'umm_al_quwain' => ['Umm Al Quwain', 'أم القيوين'],
        'ras_al_khaimah' => ['Ras Al Khaimah', 'رأس الخيمة'],
        'fujairah' => ['Fujairah', 'الفجيرة'],
    ];

    public function prepare(User $user, array $data): array
    {
        return DB::transaction(function () use ($user, $data): array {
            User::query()
                ->whereKey($user->id)
                ->lockForUpdate()
                ->firstOrFail();

            $cart = Cart::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $cart) {
                $this->fail('سلة التسوق فارغة.', 'Your basket is empty.');
            }

            $cartItems = $cart->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($cartItems->count() > 100) {
                $this->fail(
                    'تحتوي السلة على عدد منتجات يتجاوز الحد المسموح.',
                    'This basket exceeds the 100-line limit.'
                );
            }

            $shopId = (int) $data['shop_id'];

            $listingIds = $cartItems->pluck('listing_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $listings = Listing::query()
                ->with(['shop', 'section', 'category', 'subcategory', 'brand'])
                ->whereIn('id', $listingIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Use both the stored cart shop_id and the current listing owner
            // to detect stale cart rows if a listing was moved or deleted.
            $selectedItems = $cartItems->filter(function ($item) use ($listings, $shopId) {
                $listing = $listings->get($item->listing_id);

                return (int) $item->shop_id === $shopId
                    || ($listing && (int) $listing->shop_id === $shopId);
            })->values();

            if ($selectedItems->isEmpty()) {
                $this->fail(
                    'لا توجد منتجات لهذا المتجر في سلتك.',
                    'There are no items from this store in your basket.'
                );
            }

            $shop = Shop::publicCatalog()
                ->whereKey($shopId)
                ->lockForUpdate()
                ->first();

            if (! $shop || $shop->currency !== 'AED') {
                $this->fail(
                    'هذا المتجر غير متاح لطلبات WhatsApp حالياً.',
                    'This store is not available for WhatsApp requests.'
                );
            }

            if (! (bool) $shop->allow_whatsapp || ! trim((string) $shop->whatsapp)) {
                $this->fail(
                    'لم يفعّل المتجر استقبال طلبات WhatsApp أو لم يضف رقماً صالحاً.',
                    'This store has not enabled WhatsApp requests or has no WhatsApp number.'
                );
            }

            $whatsappNumber = $this->normalizeWhatsAppNumber((string) $shop->whatsapp);
            $locale = app()->getLocale();
            $isArabic = $locale === 'ar';

            $rows = [];
            $subtotalFils = 0;
            $totalQuantity = 0;

            foreach ($selectedItems as $cartItem) {
                /** @var Listing|null $listing */
                $listing = $listings->get($cartItem->listing_id);

                if (! $listing || (int) $listing->shop_id !== $shopId) {
                    $this->fail(
                        'أحد المنتجات في السلة لم يعد متاحاً لدى هذا المتجر.',
                        'A basket item is no longer available from this store.'
                    );
                }

                $quantity = (int) $cartItem->quantity;

                $available = (bool) $listing->active
                    && $listing->status === 'published'
                    && $listing->published_at !== null
                    && ! $listing->published_at->isFuture()
                    && (! $listing->expires_at || ! $listing->expires_at->isPast())
                    && $listing->currency === 'AED'
                    && (int) $listing->quantity >= $quantity
                    && $quantity >= 1
                    && $quantity <= 99;

                if (! $available) {
                    $this->fail(
                        'أحد المنتجات لم يعد متاحاً بالكمية المطلوبة. حدّث السلة وحاول مجدداً.',
                        'An item is no longer available in the requested quantity. Refresh your basket and try again.'
                    );
                }

                $method = trim((string) $listing->shipping_method);

                // Raslo is deliberately not supported or invoked here.
                if ($method === 'Raslo' || ! in_array($method, self::METHODS, true)) {
                    $this->fail(
                        'طريقة الشحن المحددة لأحد المنتجات غير متاحة في طلب WhatsApp.',
                        'The shipping method selected for an item is not supported in WhatsApp checkout.'
                    );
                }

                $unitFils = AedAmount::fils($listing->getRawOriginal('price'));

                if ($unitFils < 1) {
                    $this->fail(
                        'سعر أحد المنتجات غير صالح لإتمام الطلب.',
                        'An item has an invalid price.'
                    );
                }

                $lineFils = $unitFils * $quantity;
                $subtotalFils += $lineFils;
                $totalQuantity += $quantity;

                $title = $isArabic && trim((string) $listing->title_ar) !== ''
                    ? $listing->title_ar
                    : $listing->title;

                $rows[] = [
                    'title' => $this->cleanText($title, 120),
                    'quantity' => $quantity,
                    'unit_price' => AedAmount::decimal($unitFils),
                    'line_total' => AedAmount::decimal($lineFils),
                    'product_url' => $listing->url,
                    'shipping_method' => $method,
                    'delivery_days' => $listing->delivery_days === null
                        ? null
                        : max(1, (int) $listing->delivery_days),
                ];
            }

            $needsAddress = collect($rows)->contains(
                fn (array $row) => $row['shipping_method'] !== 'Pickup'
            );

            $address = $this->buildAddress($data, $needsAddress, $isArabic);

            $shopName = $isArabic && trim((string) $shop->name_ar) !== ''
                ? $shop->name_ar
                : $shop->name;

            $message = $this->buildMessage(
                shopName: $this->cleanText($shopName, 120),
                rows: $rows,
                subtotal: AedAmount::decimal($subtotalFils),
                totalQuantity: $totalQuantity,
                recipientName: $this->cleanText($data['recipient_name'], 120),
                recipientPhone: $data['recipient_phone'],
                address: $address,
                needsAddress: $needsAddress,
                isArabic: $isArabic
            );

            return [
                'shop' => [
                    'id' => (int) $shop->id,
                    'name' => $this->cleanText($shopName, 120),
                ],
                'whatsapp_number' => $whatsappNumber,
                'message' => $message,
                'currency' => 'AED',
                'subtotal' => AedAmount::decimal($subtotalFils),
                'lines_count' => count($rows),
                'total_quantity' => $totalQuantity,
                'items' => $rows,
                'request_type' => 'inquiry_only',
            ];
        }, 3);
    }

    private function buildAddress(array $data, bool $needsAddress, bool $isArabic): array
    {
        $required = ['emirate', 'city', 'area', 'address_line', 'building'];

        if ($needsAddress) {
            foreach ($required as $field) {
                if (! isset($data[$field]) || trim((string) $data[$field]) === '') {
                    $this->fail(
                        'أدخل الإمارة والمدينة والمنطقة والعنوان والمبنى لتوصيل المنتجات.',
                        'Enter the emirate, city, area, street address and building for delivery items.'
                    );
                }
            }

            if (! isset(self::EMIRATES[$data['emirate']])) {
                $this->fail('اختر إمارة صحيحة.', 'Choose a valid emirate.');
            }
        }

        $mapUrl = null;

        if (! empty($data['map_url'])) {
            $mapUrl = $this->validateGoogleMapsUrl((string) $data['map_url']);
        }

        $address = [];

        if ($needsAddress) {
            $emirateIndex = $isArabic ? 1 : 0;

            $address = [
                'emirate' => self::EMIRATES[$data['emirate']][$emirateIndex],
                'city' => $this->cleanText($data['city'], 120),
                'area' => $this->cleanText($data['area'], 120),
                'address_line' => $this->cleanText($data['address_line'], 500),
                'building' => $this->cleanText($data['building'], 120),
                'unit' => $this->cleanText($data['unit'] ?? '', 60),
                'landmark' => $this->cleanText($data['landmark'] ?? '', 200),
                'map_url' => $mapUrl,
            ];
        }

        $address['delivery_notes'] = $this->cleanText($data['delivery_notes'] ?? '', 500);

        return $address;
    }

    private function buildMessage(
        string $shopName,
        array $rows,
        string $subtotal,
        int $totalQuantity,
        string $recipientName,
        string $recipientPhone,
        array $address,
        bool $needsAddress,
        bool $isArabic
    ): string {
        $lines = [];

        if ($isArabic) {
            $lines[] = 'طلب شراء لدى '.$shopName.' عبر مُروَّج.كم';
            $lines[] = '';
            $lines[] = 'المنتجات:';
        } else {
            $lines[] = 'New shopping request for '.$shopName.' via murwaj.com';
            $lines[] = '';
            $lines[] = 'Items:';
        }

        foreach ($rows as $index => $row) {
            $lines[] = ($index + 1).'. '.$row['title']
                .' × '.$row['quantity']
                .($isArabic ? ' — ' : ' — ')
                .'AED '.$row['unit_price']
                .($isArabic ? ' للوحدة' : ' each')
                .' ('.'AED '.$row['line_total'].')';

            $lines[] = '   '.($isArabic ? 'الشحن: ' : 'Shipping: ')
                .$this->shippingLabel($row['shipping_method'], $isArabic)
                .' · '
                .$this->deliveryDaysLabel($row['delivery_days'], $isArabic);

            $lines[] = '   '.($isArabic ? 'رابط المنتج: ' : 'Product link: ')
                .$row['product_url'];
        }

        $lines[] = '';

        if ($isArabic) {
            $lines[] = 'إجمالي الكميات: '.$totalQuantity;
            $lines[] = 'إجمالي المنتجات: AED '.$subtotal;
            $lines[] = '';
            $lines[] = 'بيانات المستلم:';
            $lines[] = 'الاسم: '.$recipientName;
            $lines[] = 'الهاتف: '.$recipientPhone;
        } else {
            $lines[] = 'Total quantity: '.$totalQuantity;
            $lines[] = 'Product subtotal: AED '.$subtotal;
            $lines[] = '';
            $lines[] = 'Recipient details:';
            $lines[] = 'Name: '.$recipientName;
            $lines[] = 'Phone: '.$recipientPhone;
        }

        if ($needsAddress) {
            if ($isArabic) {
                $lines[] = 'العنوان: '.$address['emirate'].'، '.$address['city'];
                $lines[] = 'المنطقة: '.$address['area'];
                $lines[] = 'الشارع والعنوان: '.$address['address_line'];
                $lines[] = 'المبنى: '.$address['building'];

                if ($address['unit'] !== '') {
                    $lines[] = 'الشقة أو الوحدة: '.$address['unit'];
                }

                if ($address['landmark'] !== '') {
                    $lines[] = 'معلم قريب: '.$address['landmark'];
                }

                if ($address['map_url']) {
                    $lines[] = 'موقع الخريطة: '.$address['map_url'];
                }
            } else {
                $lines[] = 'Address: '.$address['emirate'].', '.$address['city'];
                $lines[] = 'Area: '.$address['area'];
                $lines[] = 'Street/address: '.$address['address_line'];
                $lines[] = 'Building: '.$address['building'];

                if ($address['unit'] !== '') {
                    $lines[] = 'Unit: '.$address['unit'];
                }

                if ($address['landmark'] !== '') {
                    $lines[] = 'Nearby landmark: '.$address['landmark'];
                }

                if ($address['map_url']) {
                    $lines[] = 'Map: '.$address['map_url'];
                }
            }
        } else {
            $lines[] = $isArabic
                ? 'طريقة الاستلام: استلام من المتجر. يرجى تأكيد موقع ووقت الاستلام.'
                : 'Fulfilment: Pickup from the store. Please confirm the pickup location and time.';
        }

        if ($address['delivery_notes'] !== '') {
            $lines[] = ($isArabic ? 'ملاحظات: ' : 'Notes: ').$address['delivery_notes'];
        }

        $methods = collect($rows)->pluck('shipping_method');

        if ($methods->contains(fn ($method) => in_array($method, ['Standard Shipping', 'Express Shipping'], true))) {
            $lines[] = '';
            $lines[] = $isArabic
                ? 'تُؤكد رسوم الشحن العادي أو السريع مباشرة مع المتجر، وهي غير مضافة إلى إجمالي المنتجات أعلاه.'
                : 'Any Standard or Express shipping fee must be confirmed directly with the store and is not included in the product subtotal above.';
        }

        if ($isArabic) {
            $lines[] = '';
            $lines[] = 'هذا طلب استفسار فقط، وليس طلباً مؤكداً أو مدفوعاً. لم يتم إنشاء طلب أو تحصيل دفعة أو حجز المخزون عبر مُروَّج.كم.';
            $lines[] = 'يرجى تأكيد توفر المنتجات وطريقة الشحن ورسومها وترتيبات الدفع مع المشتري.';
        } else {
            $lines[] = '';
            $lines[] = 'This is an inquiry only, not a confirmed or paid order. No order, payment or stock reservation has been created by murwaj.com.';
            $lines[] = 'Please confirm product availability, shipping arrangements, any shipping fees and payment arrangements with the buyer.';
        }

        return implode("\n", $lines);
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

    private function deliveryDaysLabel(?int $days, bool $isArabic): string
    {
        if ($days === null) {
            return $isArabic ? 'المدة تؤكد مع المتجر' : 'Timing to be confirmed with the store';
        }

        return $isArabic ? $days.' أيام' : $days.' days';
    }

    private function normalizeWhatsAppNumber(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        // UAE local format, e.g. 0501234567.
        if (str_starts_with($digits, '0') && in_array(strlen($digits), [9, 10], true)) {
            $digits = '971'.substr($digits, 1);
        }

        if (! preg_match('/^[1-9][0-9]{7,14}$/D', $digits)) {
            $this->fail(
                'رقم WhatsApp الخاص بالمتجر غير صالح.',
                'The store WhatsApp number is invalid.'
            );
        }

        return $digits;
    }

    private function validateGoogleMapsUrl(string $url): string
    {
        $parts = parse_url(trim($url));

        if (! is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || isset($parts['user'])
            || isset($parts['pass'])
            || (isset($parts['port']) && (int) $parts['port'] !== 443)) {
            $this->fail(
                'رابط الخريطة يجب أن يكون رابط Google Maps آمناً عبر HTTPS.',
                'The map link must be a secure Google Maps HTTPS URL.'
            );
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');

        $valid = match ($host) {
            'maps.app.goo.gl' => strlen($path) > 1,
            'maps.google.com' => str_starts_with($path, '/maps') || $path === '/',
            'google.com', 'www.google.com' => str_starts_with($path, '/maps'),
            'goo.gl' => str_starts_with($path, '/maps'),
            default => false,
        };

        if (! $valid) {
            $this->fail(
                'استخدم رابط مشاركة من Google Maps فقط.',
                'Use a Google Maps sharing link only.'
            );
        }

        return $url;
    }

    private function cleanText(mixed $value, int $limit): string
    {
        $value = is_scalar($value) ? (string) $value : '';
        $value = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $value) ?? '';
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';

        return trim(mb_substr($value, 0, $limit));
    }

    private function fail(string $arabic, string $english): never
    {
        throw ValidationException::withMessages([
            'cart' => app()->getLocale() === 'ar' ? $arabic : $english,
        ]);
    }
}
