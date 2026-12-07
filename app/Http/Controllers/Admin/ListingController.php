<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Artesaos\SEOTools\Facades\SEOMeta;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ListingController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => [
                'nullable',
                Rule::in(['draft', 'published', 'expired', 'archived']),
            ],
            'active' => ['nullable', 'in:0,1'],
            'featured' => ['nullable', 'in:0,1'],
            'shop_id' => ['nullable', 'integer', 'exists:shops,id'],
        ]);

        $listings = Listing::query()
            ->with(['shop', 'user'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('title_ar', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($filters['status'] ?? null, function ($query, $status) {
                $query->where('status', $status);
            })
            ->when(
                isset($filters['active']) && $filters['active'] !== '',
                fn ($query) => $query->where('active', (bool) (int) $filters['active'])
            )
            ->when(
                isset($filters['featured']) && $filters['featured'] !== '',
                fn ($query) => $query->where('featured', (bool) (int) $filters['featured'])
            )
            ->when(
                $filters['shop_id'] ?? null,
                fn ($query, $shopId) => $query->where('shop_id', $shopId)
            )
            ->latest()
            ->paginate(20)
            ->withQueryString();

        SEOMeta::setTitle('Listings');

        return view('admin.listings.index', compact('listings'));
    }

    public function edit(Listing $listing): View
    {
        $listing->load([
            'shop.user',
            'shop.activeSubscription.plan',
            'user',
        ]);

        SEOMeta::setTitle('Edit Listing');

        return view('admin.listings.edit', compact('listing'));
    }

    public function update(Request $request, Listing $listing): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'title_ar' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description' => ['sometimes', 'required', 'string'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'quantity' => ['sometimes', 'required', 'integer', 'min:0'],

            'status' => [
                'sometimes',
                'required',
                Rule::in(['draft', 'published', 'expired', 'archived']),
            ],
            'active' => ['sometimes', 'required', 'boolean'],
            'featured' => ['sometimes', 'required', 'boolean'],

            'published_at' => ['sometimes', 'nullable', 'date'],

            'expiry_mode' => [
                'sometimes',
                'required',
                Rule::in(['keep', 'extend', 'custom']),
            ],
            'extend_days' => [
                'required_if:expiry_mode,extend',
                'integer',
                Rule::in([7, 14, 30, 60, 90, 180]),
            ],
            'expires_at' => [
                'required_if:expiry_mode,custom',
                'nullable',
                'date',
                'after:now',
            ],
            'reactivate' => ['sometimes', 'boolean'],

            'image' => ['sometimes', 'nullable', 'image', 'max:5120'],
        ]);

        foreach ([
            'title',
            'title_ar',
            'description',
            'price',
            'quantity',
            'status',
        ] as $field) {
            if (array_key_exists($field, $validated)) {
                $listing->{$field} = $validated[$field];
            }
        }

        if (array_key_exists('active', $validated)) {
            $listing->active = (bool) $validated['active'];
        }

        if (array_key_exists('featured', $validated)) {
            $listing->featured = (bool) $validated['featured'];
            $listing->featured_at = $listing->featured
                ? ($listing->featured_at ?? now())
                : null;
        }

        if (array_key_exists('published_at', $validated)) {
            $listing->published_at = $validated['published_at'];
        }

        /*
        |--------------------------------------------------------------------------
        | Listing expiry management
        |--------------------------------------------------------------------------
        */

        $expiryMode = $validated['expiry_mode'] ?? 'keep';

        if ($expiryMode === 'extend') {
            $baseDate = $listing->expires_at && $listing->expires_at->isFuture()
                ? $listing->expires_at->copy()
                : now();

            $listing->expires_at = $baseDate->addDays(
                (int) $validated['extend_days']
            );

            // An explicit renewal republishes the listing.
            $listing->status = 'published';
            $listing->active = true;

            if (
                ! $listing->published_at
                || $listing->published_at->isFuture()
            ) {
                $listing->published_at = now();
            }
        }

        if ($expiryMode === 'custom') {
            $customExpiry = Carbon::parse($validated['expires_at']);

            if (
                $listing->published_at
                && $customExpiry->lessThanOrEqualTo($listing->published_at)
            ) {
                throw ValidationException::withMessages([
                    'expires_at' => 'The expiry date must be later than the publication date.',
                ]);
            }

            $listing->expires_at = $customExpiry;
        }

        if ($request->boolean('reactivate')) {
            if (
                ! $listing->expires_at
                || ! $listing->expires_at->isFuture()
            ) {
                throw ValidationException::withMessages([
                    'reactivate' => 'Set a future expiry date before reactivating this listing.',
                ]);
            }

            $listing->status = 'published';
            $listing->active = true;

            if (
                ! $listing->published_at
                || $listing->published_at->isFuture()
            ) {
                $listing->published_at = now();
            }
        }

        if (
            $listing->published_at
            && $listing->expires_at
            && $listing->expires_at->lessThanOrEqualTo($listing->published_at)
        ) {
            throw ValidationException::withMessages([
                'expires_at' => 'The expiry date must be later than the publication date.',
            ]);
        }

        $tryingToPublish = (
            array_key_exists('status', $validated)
            && $validated['status'] === 'published'
        ) || (
            array_key_exists('active', $validated)
            && (bool) $validated['active']
        );

        if (
            $tryingToPublish
            && $listing->expires_at
            && $listing->expires_at->lessThanOrEqualTo(now())
        ) {
            throw ValidationException::withMessages([
                'expires_at' => 'This listing has expired. Extend its expiry before publishing it.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Main image replacement
        |--------------------------------------------------------------------------
        */

        $oldImage = $listing->image;
        $newImagePath = null;

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = Str::uuid().'.'.$file->extension();

            $newImagePath = $file->storeAs(
                'products',
                $filename,
                'public'
            );

            if ($newImagePath === false) {
                throw ValidationException::withMessages([
                    'image' => 'The image could not be uploaded. Please try again.',
                ]);
            }

            $listing->image = $filename;
        }

        try {
            $listing->save();
        } catch (Throwable $exception) {
            if (is_string($newImagePath)) {
                Storage::disk('public')->delete($newImagePath);
            }

            throw $exception;
        }

        // Delete the previous local image only after the DB update succeeds.
        if (
            is_string($newImagePath)
            && is_string($oldImage)
            && $oldImage !== ''
            && basename($oldImage) === $oldImage
        ) {
            Storage::disk('public')->delete('products/'.$oldImage);
        }

        return redirect()
            ->back()
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Listing $listing): RedirectResponse
    {
        // Listing uses SoftDeletes; the underlying record is retained.
        $listing->delete();

        return redirect()
            ->back()
            ->with('success', 'Product deleted successfully.');
    }

    public function featured(Listing $listing): RedirectResponse
    {
        $listing->update([
            'featured' => true,
            'featured_at' => now(),
        ]);

        return redirect()
            ->back()
            ->with('success', 'Listing featured successfully.');
    }

    public function unfeatured(Listing $listing): RedirectResponse
    {
        $listing->update([
            'featured' => false,
            'featured_at' => null,
        ]);

        return redirect()
            ->back()
            ->with('success', 'Listing removed from featured.');
    }
}
