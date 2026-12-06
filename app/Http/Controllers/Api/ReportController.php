<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportRequest;
use App\Models\Listing;
use App\Models\Shop;
use App\Services\Moderation\ReportSubmission;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function storeListing(
        StoreReportRequest $request,
        Listing $listing,
        ReportSubmission $submission
    ): JsonResponse {
        $listing = Listing::active()
            ->with('shop')
            ->whereKey($listing->id)
            ->firstOrFail();

        $report = $submission->submit(
            $request->user(),
            $listing,
            $request->validated()
        );

        return response()->json([
            'data' => [
                'id' => $report->id,
                'status' => $report->status,
                'message' => 'Your report was submitted for review.',
            ],
        ], 201);
    }

    public function storeShop(
        StoreReportRequest $request,
        Shop $shop,
        ReportSubmission $submission
    ): JsonResponse {
        $shop = Shop::publicCatalog()->whereKey($shop->id)->firstOrFail();

        $report = $submission->submit(
            $request->user(),
            $shop,
            $request->validated()
        );

        return response()->json([
            'data' => [
                'id' => $report->id,
                'status' => $report->status,
                'message' => 'Your report was submitted for review.',
            ],
        ], 201);
    }
}
