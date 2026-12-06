<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\WhatsAppCartCheckoutRequest;
use App\Services\Checkout\WhatsAppCartCheckoutService;
use Illuminate\Http\JsonResponse;

class WhatsAppCartCheckoutController extends Controller
{
    public function store(
        WhatsAppCartCheckoutRequest $request,
        WhatsAppCartCheckoutService $checkout
    ): JsonResponse {
        $result = $checkout->prepare($request->user(), $request->validated());

        return response()
            ->json(['data' => $result])
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
