<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Models\Listing;
use App\Models\Shop;
use App\Services\Moderation\ReportSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function createListing(Listing $listing): View
    {
        $listing = Listing::active()
            ->with('shop')
            ->whereKey($listing->id)
            ->firstOrFail();

        return view('reports.create', [
            'targetType' => 'listing',
            'targetName' => $listing->title,
            'targetUrl' => $listing->url,
            'formAction' => route('reports.listings.store', $listing),
        ]);
    }

    public function storeListing(
        StoreReportRequest $request,
        Listing $listing,
        ReportSubmission $submission
    ): RedirectResponse {
        $listing = Listing::active()
            ->with('shop')
            ->whereKey($listing->id)
            ->firstOrFail();

        $submission->submit($request->user(), $listing, $request->validated());

        return redirect($listing->url)->with(
            'report_submitted',
            'Thank you. Your report has been sent to the moderation team.'
        );
    }

    public function createShop(Shop $shop): View
    {
        $shop = Shop::publicCatalog()->whereKey($shop->id)->firstOrFail();

        return view('reports.create', [
            'targetType' => 'shop',
            'targetName' => $shop->name,
            'targetUrl' => route('shop', ['slug' => $shop->slug]),
            'formAction' => route('reports.shops.store', $shop),
        ]);
    }

    public function storeShop(
        StoreReportRequest $request,
        Shop $shop,
        ReportSubmission $submission
    ): RedirectResponse {
        $shop = Shop::publicCatalog()->whereKey($shop->id)->firstOrFail();

        $submission->submit($request->user(), $shop, $request->validated());

        return redirect()->route('shop', ['slug' => $shop->slug])->with(
            'report_submitted',
            'Thank you. Your report has been sent to the moderation team.'
        );
    }
}
