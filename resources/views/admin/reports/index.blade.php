<x-app-layout>
    <div class="mx-auto max-w-7xl space-y-6 px-4 py-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-black uppercase tracking-widest text-orange-600">Trust & Safety</p>
                <h1 class="mt-1 text-3xl font-black text-slate-900 dark:text-white">Reports & Moderation</h1>
                <p class="mt-2 text-sm text-slate-500">Review reports about products and stores. Report submissions never hide content automatically.</p>
            </div>
            <form method="GET" class="flex items-center gap-2">
                <select name="status" class="rounded-xl border-slate-300 dark:border-slate-600 dark:bg-slate-800 dark:text-white">
                    <option value="">All statuses</option>
                    @foreach (['pending', 'reviewing', 'resolved', 'dismissed'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
                <button class="rounded-xl bg-slate-900 px-4 py-2 font-bold text-white">Filter</button>
            </form>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-green-200 bg-green-50 p-4 font-semibold text-green-800">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-700">
                @foreach ($errors->all() as $error) <p>{{ $error }}</p> @endforeach
            </div>
        @endif

        <div class="space-y-4">
            @forelse ($reports as $report)
                @php
                    $target = $report->reportable;
                    $isListing = $target instanceof \App\Models\Listing;
                    $isShop = $target instanceof \App\Models\Shop;
                    $targetName = $isListing ? $target->title : ($isShop ? $target->name : 'Content no longer available');
                    $targetUrl = $isListing ? $target->url : ($isShop ? route('shop', ['slug' => $target->slug]) : null);
                    $reasons = [
                        'scam' => 'Fraud or scam',
                        'counterfeit' => 'Counterfeit goods',
                        'prohibited' => 'Prohibited item',
                        'misleading' => 'Misleading information',
                        'inappropriate' => 'Inappropriate content',
                        'other' => 'Other',
                    ];
                @endphp

                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-400">
                                #{{ $report->id }} · {{ $isListing ? 'Product' : ($isShop ? 'Store' : 'Unknown target') }}
                            </p>
                            <h2 class="mt-1 text-lg font-black text-slate-900 dark:text-white">{{ $targetName }}</h2>
                            @if ($targetUrl)
                                <a href="{{ $targetUrl }}" target="_blank" rel="noopener noreferrer" class="text-sm font-semibold text-orange-600 underline">Open content</a>
                            @endif
                        </div>
                        <span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-black text-orange-800">{{ strtoupper($report->status) }}</span>
                    </div>

                    <div class="mt-4 grid gap-2 text-sm text-slate-600 dark:text-slate-300 sm:grid-cols-3">
                        <p><strong>Reason:</strong> {{ $reasons[$report->reason] ?? $report->reason }}</p>
                        <p><strong>Reporter:</strong> {{ $report->reporter?->name ?? 'Deleted account' }}</p>
                        <p><strong>Submitted:</strong> {{ $report->created_at->format('Y-m-d H:i') }}</p>
                    </div>
                    <p class="mt-3 whitespace-pre-wrap rounded-xl bg-slate-50 p-4 text-sm text-slate-800 dark:bg-slate-800 dark:text-slate-200">{{ $report->details }}</p>

                    <form method="POST" action="{{ route('reports.update', $report) }}" class="mt-4 grid gap-3 border-t border-slate-100 pt-4 dark:border-slate-700">
                        @csrf
                        @method('PATCH')
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-bold text-slate-500">Decision</label>
                                <select name="status" class="w-full rounded-xl border-slate-300 dark:border-slate-600 dark:bg-slate-800 dark:text-white">
                                    <option value="reviewing" @selected($report->status === 'reviewing')>Under review</option>
                                    <option value="resolved" @selected($report->status === 'resolved')>Resolved</option>
                                    <option value="dismissed" @selected($report->status === 'dismissed')>Dismiss report</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-bold text-slate-500">Internal notes</label>
                                <input name="admin_notes" maxlength="2000" value="{{ old('admin_notes', $report->admin_notes) }}" placeholder="Optional moderation notes" class="w-full rounded-xl border-slate-300 dark:border-slate-600 dark:bg-slate-800 dark:text-white">
                            </div>
                        </div>

                        @if ($target)
                            <label class="flex items-center gap-2 text-sm font-semibold text-red-700">
                                <input type="checkbox" name="take_action" value="1" class="rounded border-red-300">
                                Hide this {{ $isListing ? 'product' : 'store' }} from the public marketplace when resolving
                            </label>
                        @endif

                        <div class="flex justify-end">
                            <button class="rounded-xl bg-orange-600 px-5 py-2.5 font-black text-white hover:bg-orange-700">Save moderation decision</button>
                        </div>
                    </form>

                    @if ($report->reviewer)
                        <p class="mt-3 text-xs text-slate-400">Last reviewed by {{ $report->reviewer->name }} · {{ optional($report->reviewed_at)->format('Y-m-d H:i') }}</p>
                    @endif
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 p-12 text-center text-slate-500 dark:border-slate-700">
                    No reports to review.
                </div>
            @endforelse
        </div>

        {{ $reports->links() }}
    </div>
</x-app-layout>
