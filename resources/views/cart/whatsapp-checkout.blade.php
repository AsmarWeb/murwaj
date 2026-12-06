@php
    $ar = app()->getLocale() === 'ar';
    $label = fn ($arabic, $english) => $ar ? $arabic : $english;
    $direction = $ar ? 'rtl' : 'ltr';
    $emirates = [
        'abu_dhabi' => ['أبوظبي', 'Abu Dhabi'],
        'dubai' => ['دبي', 'Dubai'],
        'sharjah' => ['الشارقة', 'Sharjah'],
        'ajman' => ['عجمان', 'Ajman'],
        'umm_al_quwain' => ['أم القيوين', 'Umm Al Quwain'],
        'ras_al_khaimah' => ['رأس الخيمة', 'Ras Al Khaimah'],
        'fujairah' => ['الفجيرة', 'Fujairah'],
    ];
@endphp

<x-main-layout>
    <main dir="{{ $direction }}"
        class="min-h-screen bg-[#faf7f2] px-4 py-8 text-slate-950 dark:bg-slate-950 dark:text-white sm:py-12">
        <div class="mx-auto max-w-5xl">
            <a href="{{ route('cart.index') }}"
                class="text-sm font-bold text-orange-700 dark:text-orange-300">
                {{ $label('العودة إلى السلة', 'Back to basket') }}
            </a>

            <header class="my-7 sm:my-9">
                <p class="text-xs font-bold uppercase tracking-widest text-orange-700 dark:text-orange-300">
                    {{ $label('طلب مباشر من المتجر', 'Direct store request') }}
                </p>
                <h1 class="mt-3 text-3xl font-black sm:text-4xl">
                    {{ $label('تأكيد تفاصيل طلبك', 'Review your request') }}
                </h1>
                <p class="mt-3 max-w-3xl leading-7 text-slate-600 dark:text-slate-300">
                    {{ $label(
                        'راجع المنتجات وطريقة الشحن التي حددها البائع، ثم أرسل طلبك إليه عبر WhatsApp.',
                        'Review the products and seller-selected shipping methods, then send your request to the store on WhatsApp.'
                    ) }}
                </p>
            </header>

            @if ($errors->any())
                <section role="alert" tabindex="-1"
                    class="mb-6 rounded-2xl border border-red-300 bg-red-50 p-5 text-red-900">
                    <h2 class="font-bold">
                        {{ $label('يرجى مراجعة البيانات التالية', 'Please review the following details') }}
                    </h2>
                    <ul class="mt-2 list-inside list-disc text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <div class="grid items-start gap-6 lg:grid-cols-3">
                <form method="POST" action="{{ route('cart.whatsapp-checkout.store', $shop) }}"
                    class="min-w-0 space-y-6 lg:col-span-2">
                    @csrf

                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:p-7">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">
                                    {{ $label('المتجر', 'Store') }}
                                </p>
                                <h2 class="mt-1 text-xl font-black">{{ $ar && $shop->name_ar ? $shop->name_ar : $shop->name }}</h2>
                            </div>
                            <span class="rounded-full bg-green-100 px-3 py-2 text-xs font-bold text-green-800 dark:bg-green-500/10 dark:text-green-300">
                                WhatsApp
                            </span>
                        </div>

                        <div class="mt-6 divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($items as $item)
                                <div class="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="min-w-0">
                                        <h3 class="font-bold">{{ $item['title'] }}</h3>
                                        <p class="mt-1 text-sm text-slate-500">
                                            {{ $label('الكمية', 'Quantity') }}: {{ $item['quantity'] }}
                                            <span class="mx-1">·</span>
                                            {{ $label('سعر الوحدة', 'Unit price') }}: AED {{ $item['unit_price'] }}
                                        </p>
                                        <div class="mt-2 flex flex-wrap gap-2 text-xs">
                                            <span class="rounded-full bg-orange-50 px-3 py-1.5 font-bold text-orange-800 dark:bg-orange-500/10 dark:text-orange-200">
                                                {{ $item['shipping_label'] }}
                                            </span>
                                            <span class="rounded-full bg-slate-100 px-3 py-1.5 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                {{ $item['delivery_label'] }}
                                            </span>
                                        </div>
                                    </div>
                                    <p class="shrink-0 font-black text-slate-900 dark:text-white">
                                        AED {{ $item['line_total'] }}
                                    </p>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-5 flex items-center justify-between border-t border-slate-200 pt-5 dark:border-slate-700">
                            <span class="font-bold">{{ $label('إجمالي المنتجات', 'Product subtotal') }}</span>
                            <strong class="text-xl font-black text-orange-600">AED {{ $subtotal }}</strong>
                        </div>
                    </section>

                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:p-7">
                        <h2 class="text-lg font-black">01 · {{ $label('بيانات المستلم', 'Recipient details') }}</h2>
                        <div class="mt-5 grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="recipient_name" class="mb-2 block text-sm font-bold">
                                    {{ $label('اسم المستلم', 'Recipient name') }} *
                                </label>
                                <input id="recipient_name" name="recipient_name" required maxlength="120"
                                    autocomplete="shipping name" value="{{ old('recipient_name', auth()->user()->name) }}"
                                    class="w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-950">
                                @error('recipient_name') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="recipient_phone" class="mb-2 block text-sm font-bold">
                                    {{ $label('رقم هاتف إماراتي', 'UAE phone number') }} *
                                </label>
                                <input id="recipient_phone" name="recipient_phone" type="tel" required maxlength="30"
                                    autocomplete="shipping tel" dir="ltr"
                                    value="{{ old('recipient_phone', auth()->user()->phone) }}"
                                    placeholder="050 123 4567"
                                    class="w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-950">
                                @error('recipient_phone') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </section>

                    @if ($needsAddress)
                        <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:p-7">
                            <h2 class="text-lg font-black">02 · {{ $label('عنوان التوصيل داخل الإمارات', 'UAE delivery address') }}</h2>
                            <p class="mt-2 text-sm text-slate-500">
                                {{ $label('طريقة الشحن محددة من البائع ولا يمكن تغييرها من هذه الصفحة.', 'Shipping methods are selected by the seller and cannot be changed here.') }}
                            </p>

                            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="emirate" class="mb-2 block text-sm font-bold">{{ $label('الإمارة', 'Emirate') }} *</label>
                                    <select id="emirate" name="emirate" required
                                        class="w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-950">
                                        <option value="">{{ $label('اختر الإمارة', 'Choose emirate') }}</option>
                                        @foreach ($emirates as $key => $names)
                                            <option value="{{ $key }}" @selected(old('emirate') === $key)>
                                                {{ $names[$ar ? 0 : 1] }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('emirate') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="city" class="mb-2 block text-sm font-bold">{{ $label('المدينة', 'City') }} *</label>
                                    <input id="city" name="city" required maxlength="120" value="{{ old('city') }}"
                                        class="w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-950">
                                    @error('city') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="area" class="mb-2 block text-sm font-bold">{{ $label('المنطقة أو الحي', 'Area or neighbourhood') }} *</label>
                                    <input id="area" name="area" required maxlength="120" value="{{ old('area') }}"
                                        class="w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-950">
                                    @error('area') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="building" class="mb-2 block text-sm font-bold">{{ $label('المبنى أو رقم الفيلا', 'Building or villa number') }} *</label>
                                    <input id="building" name="building" required maxlength="120" value="{{ old('building') }}"
                                        class="w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-950">
                                    @error('building') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="address_line" class="mb-2 block text-sm font-bold">{{ $label('الشارع والعنوان التفصيلي', 'Street and detailed address') }} *</label>
                                    <input id="address_line" name="address_line" required minlength="5" maxlength="500"
                                        value="{{ old('address_line') }}"
                                        class="w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-950">
                                    @error('address_line') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="unit" class="mb-2 block text-sm font-bold">{{ $label('الشقة أو الطابق (اختياري)', 'Unit or floor (optional)') }}</label>
                                    <input id="unit" name="unit" maxlength="60" value="{{ old('unit') }}"
                                        class="w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-950">
                                    @error('unit') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label for="landmark" class="mb-2 block text-sm font-bold">{{ $label('معلم قريب (اختياري)', 'Nearby landmark (optional)') }}</label>
                                    <input id="landmark" name="landmark" maxlength="200" value="{{ old('landmark') }}"
                                        class="w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-950">
                                    @error('landmark') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="map_url" class="mb-2 block text-sm font-bold">{{ $label('رابط موقع Google Maps (اختياري)', 'Google Maps location link (optional)') }}</label>
                                    <input id="map_url" name="map_url" type="url" maxlength="2048" dir="ltr"
                                        placeholder="https://maps.app.goo.gl/..."
                                        value="{{ old('map_url') }}"
                                        class="w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-950">
                                    @error('map_url') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </section>
                    @else
                        <section class="rounded-2xl border border-blue-200 bg-blue-50 p-5 text-blue-950 dark:border-blue-900/50 dark:bg-blue-950/20 dark:text-blue-100">
                            <h2 class="font-bold">{{ $label('الاستلام من المتجر', 'Store pickup') }}</h2>
                            <p class="mt-2 text-sm leading-6">
                                {{ $label('كل المنتجات في هذه المجموعة محددة للاستلام من المتجر. لا حاجة لإدخال عنوان توصيل؛ سيؤكد البائع موقع ووقت الاستلام عبر WhatsApp.', 'Every item in this store group is marked for pickup. No delivery address is needed; the seller will confirm the pickup location and time on WhatsApp.') }}
                            </p>
                        </section>
                    @endif

                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:p-7">
                        <label for="delivery_notes" class="mb-2 block text-sm font-bold">
                            {{ $label('ملاحظات وتعليمات إضافية (اختياري)', 'Additional delivery notes (optional)') }}
                        </label>
                        <textarea id="delivery_notes" name="delivery_notes" maxlength="500" rows="3"
                            class="w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 dark:border-slate-600 dark:bg-slate-950">{{ old('delivery_notes') }}</textarea>
                        @error('delivery_notes')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </section>

                    <section class="rounded-3xl bg-slate-900 p-5 text-white">
                        @if ($needsShippingFeeConfirmation)
                            <p class="mb-3 text-sm leading-6 text-slate-200">
                                {{ $label(
                                    'رسوم الشحن العادي أو السريع غير مضافة إلى إجمالي المنتجات. اتفق مع المتجر عليها قبل الدفع.',
                                    'Standard or Express shipping fees are not included in the product subtotal. Confirm any such fee with the store before paying.'
                                ) }}
                            </p>
                        @endif

                        <p class="mb-4 text-sm leading-6 text-slate-200">
                            {{ $label(
                                'هذا طلب استفسار غير ملزم. لا يتم إنشاء طلب شراء أو تحصيل دفعة أو حجز المخزون من خلال مُروَّج.كم. على البائع تأكيد التوفر والتفاصيل معك.',
                                'This is a non-binding inquiry. Murwaj does not create an order, collect payment or reserve stock here. The seller must confirm availability and details with you.'
                            ) }}
                        </p>

                        <button type="submit"
                            class="w-full rounded-xl bg-green-600 px-5 py-4 font-black text-white transition hover:bg-green-700 focus:outline-none focus:ring-4 focus:ring-green-300">
                            {{ $label('إرسال الطلب إلى WhatsApp', 'Send request to WhatsApp') }} ↗
                        </button>
                    </section>
                </form>

                <aside class="space-y-5 lg:sticky lg:top-6">
                    <section class="rounded-3xl border border-slate-200 bg-white p-6 dark:border-slate-700 dark:bg-slate-900">
                        <h2 class="font-black">{{ $label('ملخص الطلب', 'Request summary') }}</h2>
                        <div class="mt-4 flex items-center justify-between text-sm">
                            <span class="text-slate-500">{{ $label('عدد المنتجات', 'Product lines') }}</span>
                            <strong>{{ count($items) }}</strong>
                        </div>
                        <div class="mt-3 flex items-center justify-between text-sm">
                            <span class="text-slate-500">{{ $label('إجمالي المنتجات', 'Product subtotal') }}</span>
                            <strong>AED {{ $subtotal }}</strong>
                        </div>
                        <p class="mt-4 border-t border-slate-200 pt-4 text-xs leading-6 text-slate-500 dark:border-slate-700">
                            {{ $label('قد تتغير الأسعار أو الكميات قبل تأكيد البائع. يعيد الخادم فحص البيانات عند إرسال الطلب.', 'Prices and availability can change before seller confirmation. The server rechecks the basket when you send the request.') }}
                        </p>
                    </section>
                </aside>
            </div>
        </div>
    </main>
</x-main-layout>
