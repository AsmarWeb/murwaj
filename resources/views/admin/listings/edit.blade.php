<x-admin>
    <x-slot name="title">Edit Listing</x-slot>

    <div class="mx-auto max-w-5xl space-y-6">

        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-black uppercase tracking-[0.2em] text-orange-600">
                    Marketplace Management
                </p>

                <h1 class="mt-2 text-2xl font-black text-slate-900 dark:text-white sm:text-3xl">
                    Edit Product
                    <span class="mx-1 text-slate-300">|</span>
                    <span dir="rtl" lang="ar">تعديل المنتج</span>
                </h1>

                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                    Update product information, pricing, availability and image.
                </p>
            </div>

            <a href="{{ route('listings.index') }}"
                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:border-orange-300 hover:text-orange-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                <span>←</span>
                Back to Listings
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm font-semibold text-green-800 dark:border-green-500/20 dark:bg-green-500/10 dark:text-green-300">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-500/20 dark:bg-red-500/10 dark:text-red-300">
                <p class="font-bold">Please check the following:</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST"
            action="{{ route('listings.update', $listing) }}"
            enctype="multipart/form-data"
            class="space-y-6">

            @csrf
            @method('PUT')

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-100 px-6 py-5 dark:border-slate-800">
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">
                        Product Information
                    </h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        المعلومات الأساسية للمنتج
                    </p>
                </div>

                <div class="grid gap-5 p-6">

                    <div>
                        <label for="title" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                            Product Name
                        </label>
                        <input id="title" name="title" type="text" required maxlength="255"
                            value="{{ old('title', $listing->title) }}"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                    </div>

                    <div dir="rtl">
                        <label for="title_ar" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                            اسم المنتج بالعربية
                        </label>
                        <input id="title_ar" name="title_ar" type="text" maxlength="255"
                            value="{{ old('title_ar', $listing->title_ar) }}"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                    </div>

                    <div>
                        <label for="description" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                            Description
                        </label>
                        <textarea id="description" name="description" rows="6" required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">{{ old('description', $listing->description) }}</textarea>
                    </div>

                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-100 px-6 py-5 dark:border-slate-800">
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">
                        Pricing & Availability
                    </h2>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        السعر والتوفر وحالة النشر
                    </p>
                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2">

                    <div>
                        <label for="price" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                            Price
                        </label>
                        <input id="price" name="price" type="number" min="0" step="0.01" required
                            value="{{ old('price', $listing->price) }}"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                    </div>

                    <div>
                        <label for="quantity" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                            Quantity
                        </label>
                        <input id="quantity" name="quantity" type="number" min="0" required
                            value="{{ old('quantity', $listing->quantity) }}"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                    </div>

                    <div>
                        <label for="status" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                            Publication Status
                        </label>
                        <select id="status" name="status" required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            @foreach (['draft' => 'Draft', 'published' => 'Published', 'expired' => 'Expired', 'archived' => 'Archived'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $listing->status) === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="active" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                            Visibility
                        </label>
                        <select id="active" name="active" required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="1" @selected((string) old('active', (int) $listing->active) === '1')>
                                Active
                            </option>
                            <option value="0" @selected((string) old('active', (int) $listing->active) === '0')>
                                Hidden
                            </option>
                        </select>
                    </div>

                    <div>
                        <label for="featured" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                            Featured Product
                        </label>
                        <select id="featured" name="featured" required
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="1" @selected((string) old('featured', (int) $listing->featured) === '1')>
                                Featured
                            </option>
                            <option value="0" @selected((string) old('featured', (int) $listing->featured) === '0')>
                                Not Featured
                            </option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="image" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                            Replace Main Image (Optional)
                        </label>

                        @if ($listing->image)
                            <div class="mb-3 flex items-center gap-4">
                                <img src="{{ asset('storage/products/' . rawurlencode(basename($listing->image))) }}"
                                    alt="{{ $listing->title }}"
                                    class="h-20 w-20 rounded-xl border border-slate-200 object-cover dark:border-slate-700">
                                <span class="text-xs text-slate-500 dark:text-slate-400">
                                    Current product image
                                </span>
                            </div>
                        @endif

                        <input id="image" name="image" type="file" accept="image/*"
                            class="block w-full rounded-xl border border-slate-200 bg-slate-50 text-sm text-slate-700 file:me-4 file:border-0 file:bg-orange-50 file:px-4 file:py-3 file:font-bold file:text-orange-700 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300 dark:file:bg-orange-500/10 dark:file:text-orange-300">
                        <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                            PNG, JPG or WEBP. Maximum size: 5 MB. Leave empty to keep the current image.
                        </p>
                    </div>

                </div>
            </section>

            {{-- LISTING PUBLICATION AND EXPIRY --}}
            <section class="overflow-hidden rounded-2xl border border-orange-200 bg-white shadow-sm dark:border-orange-500/20 dark:bg-slate-900">
                <div class="border-b border-orange-100 bg-orange-50/70 px-6 py-5 dark:border-orange-500/10 dark:bg-orange-500/5">
                    <h2 class="text-lg font-black text-slate-900 dark:text-white">
                        Publication & Listing Expiry
                        <span class="mx-1 text-slate-300">|</span>
                        <span dir="rtl" lang="ar">النشر وصلاحية الإعلان</span>
                    </h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                        Manage this listing's publication dates and renewal without changing the merchant's subscription.
                    </p>
                </div>

                <div class="grid gap-5 p-6 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-950">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Current expiry
                        </p>
                        <p class="mt-2 text-base font-black text-slate-900 dark:text-white">
                            {{ optional($listing->expires_at)->format('M d, Y · H:i') ?? 'No expiry date' }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-950">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                            Merchant plan · Reference only
                        </p>
                        <p class="mt-2 text-base font-black text-slate-900 dark:text-white">
                            {{ $listing->shop?->activeSubscription?->plan?->name ?? 'No active plan' }}
                        </p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Plan listing duration:
                            {{ $listing->shop?->activeSubscription?->plan?->listing_duration ?? '—' }}
                            days
                        </p>
                    </div>

                    <div>
                        <label for="published_at" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                            Publication Date
                        </label>
                        <input id="published_at" name="published_at" type="datetime-local"
                            value="{{ old('published_at', $listing->published_at?->format('Y-m-d\TH:i')) }}"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                        @error('published_at')
                            <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="expiry_mode" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                            Expiry Action
                        </label>
                        <select id="expiry_mode" name="expiry_mode"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="keep" @selected(old('expiry_mode', 'keep') === 'keep')>
                                Keep current expiry
                            </option>
                            <option value="extend" @selected(old('expiry_mode') === 'extend')>
                                Extend listing validity
                            </option>
                            <option value="custom" @selected(old('expiry_mode') === 'custom')>
                                Set a custom expiry date
                            </option>
                        </select>
                        @error('expiry_mode')
                            <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="extend_days" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                            Extension Period
                        </label>
                        <select id="extend_days" name="extend_days"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            @foreach ([7, 14, 30, 60, 90, 180] as $days)
                                <option value="{{ $days }}" @selected((int) old('extend_days', 30) === $days)>
                                    {{ $days }} days
                                </option>
                            @endforeach
                        </select>
                        @error('extend_days')
                            <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="expires_at" class="mb-2 block text-sm font-bold text-slate-700 dark:text-slate-300">
                            Custom Expiry Date
                        </label>
                        <input id="expires_at" name="expires_at" type="datetime-local"
                            value="{{ old('expires_at', $listing->expires_at?->format('Y-m-d\TH:i')) }}"
                            class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-slate-900 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Used only when "Set a custom expiry date" is selected.
                        </p>
                        @error('expires_at')
                            <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                            <input type="checkbox" name="reactivate" value="1"
                                @checked(old('reactivate'))
                                class="mt-1 h-4 w-4 rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                            <span>
                                <span class="block text-sm font-bold text-slate-900 dark:text-white">
                                    Reactivate this listing
                                    <span class="mx-1 text-slate-300">|</span>
                                    إعادة تفعيل الإعلان
                                </span>
                                <span class="mt-1 block text-xs text-slate-500 dark:text-slate-400">
                                    Requires a future expiry date. The listing will be marked as published and active.
                                </span>
                            </span>
                        </label>
                        @error('reactivate')
                            <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            <div class="flex flex-wrap items-center justify-end gap-3">
                <a href="{{ route('listings.index') }}"
                    class="rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-bold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                    Cancel
                </a>

                <button type="submit"
                    class="rounded-xl bg-orange-600 px-6 py-3 text-sm font-black text-white shadow-lg shadow-orange-600/20 transition hover:bg-orange-700 focus:outline-none focus:ring-4 focus:ring-orange-500/20">
                    Save Changes
                </button>
            </div>

        </form>
    </div>
</x-admin>
