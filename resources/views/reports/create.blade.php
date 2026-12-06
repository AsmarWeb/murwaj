<x-app-layout>
    <div class="mx-auto max-w-3xl px-4 py-10">
        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
            <div class="border-b border-slate-100 bg-orange-50 px-6 py-6 dark:border-slate-700 dark:bg-orange-500/10">
                <p class="text-xs font-black uppercase tracking-widest text-orange-600">Murwaj Trust & Safety</p>
                <h1 class="mt-2 text-2xl font-black text-slate-900 dark:text-white">
                    Report {{ $targetType === 'listing' ? 'product' : 'store' }} | الإبلاغ عن {{ $targetType === 'listing' ? 'منتج' : 'متجر' }}
                </h1>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $targetName }}</p>
                <a href="{{ $targetUrl }}" class="mt-2 inline-block text-sm font-bold text-orange-700 underline" target="_blank" rel="noopener noreferrer">
                    View reported content
                </a>
            </div>

            <form method="POST" action="{{ $formAction }}" class="space-y-6 p-6">
                @csrf

                @if ($errors->any())
                    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <div>
                    <label for="reason" class="mb-2 block font-bold text-slate-800 dark:text-white">
                        Reason | سبب البلاغ
                    </label>
                    <select id="reason" name="reason" required class="w-full rounded-xl border-slate-300 bg-white p-3 dark:border-slate-600 dark:bg-slate-800 dark:text-white">
                        <option value="">Choose a reason | اختر السبب</option>
                        <option value="scam" @selected(old('reason') === 'scam')>Fraud or scam | احتيال أو نصب</option>
                        <option value="counterfeit" @selected(old('reason') === 'counterfeit')>Counterfeit goods | منتجات مقلدة</option>
                        <option value="prohibited" @selected(old('reason') === 'prohibited')>Prohibited item | منتج محظور</option>
                        <option value="misleading" @selected(old('reason') === 'misleading')>Misleading information | معلومات مضللة</option>
                        <option value="inappropriate" @selected(old('reason') === 'inappropriate')>Inappropriate content | محتوى غير مناسب</option>
                        <option value="other" @selected(old('reason') === 'other')>Other | سبب آخر</option>
                    </select>
                </div>

                <div>
                    <label for="details" class="mb-2 block font-bold text-slate-800 dark:text-white">
                        Details | التفاصيل
                    </label>
                    <textarea id="details" name="details" rows="5" minlength="10" maxlength="2000" required
                        placeholder="Explain the issue clearly. | اشرح المشكلة بوضوح."
                        class="w-full rounded-xl border-slate-300 bg-white p-3 dark:border-slate-600 dark:bg-slate-800 dark:text-white">{{ old('details') }}</textarea>
                    <p class="mt-2 text-xs text-slate-500">Provide accurate information. False or abusive reports may result in account restrictions.</p>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <a href="{{ $targetUrl }}" class="text-sm font-bold text-slate-500 underline">Cancel | إلغاء</a>
                    <button type="submit" class="rounded-xl bg-orange-600 px-6 py-3 font-black text-white hover:bg-orange-700">
                        Submit report | إرسال البلاغ
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
