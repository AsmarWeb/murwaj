@php
    $ar = app()->getLocale() === 'ar';
    $label = fn ($a, $e) => $ar ? $a : $e;
@endphp
<x-main-layout>
    <main dir="{{ $ar ? 'rtl' : 'ltr' }}" class="min-h-screen bg-[#faf7f2] px-4 py-10 text-slate-950 dark:bg-slate-950 dark:text-white">
        <div class="mx-auto max-w-3xl">
            <a href="{{ route('cart.index') }}" class="text-sm font-bold text-orange-700 dark:text-orange-300">{{ $label('العودة إلى السلة', 'Back to basket') }}</a>
            <header class="my-8">
                <p class="text-xs font-bold uppercase tracking-widest text-orange-700 dark:text-orange-300">Murwaj</p>
                <h1 class="mt-3 text-3xl font-black">{{ $label('استعادة عملية دفع سابقة', 'Recover a previous payment') }}</h1>
                <p class="mt-3 leading-7 text-slate-600 dark:text-slate-300">
                    {{ $label('الشراء الجديد للمنتجات يتم بالتواصل مع المتجر عبر WhatsApp. يمكنك من هنا فقط متابعة محاولات Stripe القديمة التي لم تُحسم بعد.', 'New physical-product requests are handled with each store through WhatsApp. This page is only for recovering older Stripe attempts that are still unresolved.') }}
                </p>
            </header>

            @if (session('success'))
                <p role="status" class="mb-5 rounded-xl bg-emerald-100 p-4 text-emerald-950">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p role="alert" class="mb-5 rounded-xl bg-red-50 p-4 text-red-900">{{ session('error') }}</p>
            @endif

            @forelse ($pendingOrders as $pending)
                <section class="mb-4 rounded-2xl border border-orange-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    <h2 class="font-bold">{{ $label('محاولة دفع معلّقة', 'Pending payment attempt') }} · {{ $pending->order_number }}</h2>
                    <p class="my-3 text-sm text-slate-600 dark:text-slate-300">
                        {{ $label('يمكنك استعادة جلسة الدفع الأصلية أو طلب إلغائها. لا تبدأ محاولة دفع جديدة لهذا الطلب.', 'You can resume the original payment session or request its cancellation. Do not start another payment for this order.') }}
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <form method="POST" action="{{ route('checkout.resume', $pending) }}">
                            @csrf
                            <button class="rounded-xl bg-orange-700 px-4 py-3 font-bold text-white">{{ $label('استعادة الدفع الأصلي', 'Resume original payment') }}</button>
                        </form>
                        <form method="POST" action="{{ route('checkout.cancel', $pending) }}">
                            @csrf
                            <button class="rounded-xl border border-slate-300 px-4 py-3 font-bold dark:border-slate-600">{{ $label('إلغاء محاولة الدفع', 'Cancel payment attempt') }}</button>
                        </form>
                    </div>
                </section>
            @empty
                <section class="rounded-2xl border border-slate-200 bg-white p-6 text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                    {{ $label('لا توجد محاولات دفع قديمة معلّقة. لإرسال طلب منتج جديد، ارجع إلى السلة واختر WhatsApp لدى المتجر.', 'No pending legacy payment attempts. To request new products, return to your basket and choose WhatsApp for each store.') }}
                </section>
            @endforelse
        </div>
    </main>
</x-main-layout>
