<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Checkout\AedAmount;
use App\Services\Checkout\PhysicalCheckoutService;
use App\Services\Checkout\ShippingMethod;
use App\Services\Checkout\StripeCheckoutGateway;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\ApiErrorException;

class CheckoutController extends Controller
{
    public function checkout(Request $request)
    {
        $pendingOrders = $request->user()->orders()
            ->where('inventory_reserved', true)
            ->whereNotNull('checkout_payload')
            ->whereNotNull('checkout_token')
            ->latest('id')
            ->get();

        return view('checkout.recovery', compact('pendingOrders'));
    }

    public function store(Request $request)
    {
        $message = app()->getLocale() === 'ar'
            ? 'لطلب المنتجات، استخدم WhatsApp من سلتك للتواصل مع كل متجر. لا يتم إنشاء دفعات جديدة للمنتجات.'
            : 'Use WhatsApp from your basket to request products from each store. New physical-product payments are disabled.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'code' => 'WHATSAPP_CHECKOUT_REQUIRED',
            ], 410);
        }

        return redirect()->route('cart.index')->with('error', $message);
    }

    public function resume(Order $order, Request $request, PhysicalCheckoutService $checkout)
    {
        $this->authorizeCheckout($order, $request);
        try {
            $result = $checkout->resume($order);
        } catch (ApiErrorException $error) {
            return back()->withErrors(['cart' => 'Payment provider unavailable. Retry this checkout later.']);
        }

        return redirect()->away($result['url']);
    }

    public function cancel(Order $order, Request $request, PhysicalCheckoutService $checkout)
    {
        $this->authorizeCheckout($order, $request);
        try {
            $checkout->cancel($order);
        } catch (ApiErrorException $error) {
            return back()->withErrors(['cart' => 'Could not confirm cancellation. Stock remains held until Stripe confirms expiry.']);
        }

        return redirect()->route('checkout')->with('success', 'Checkout status refreshed. Paid orders remain valid; expired checkouts release their stock.');
    }

    private function authorizeCheckout(Order $order, Request $request): void
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);
        abort_unless($order->checkout_token && $order->checkout_currency === 'AED' && $order->checkout_payload, 404);
    }

    public function success(Order $order, Request $request, PhysicalCheckoutService $checkout, StripeCheckoutGateway $gateway)
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);
        $request->validate(['session_id' => ['required', 'string', 'max:255', 'regex:/^cs_[A-Za-z0-9_]+$/D']]);
        $session = $gateway->retrieve($request->string('session_id')->toString());
        $checkout->assertIdentity($order, $session);
        $checkout->synchronize($session);
        $order->refresh();
        if (! $order->isPaid()) {
            return redirect()->route('cart.index')->with('error', 'Payment has not been confirmed.');
        }

        return view('checkout.success', ['orders' => collect([$order->load('shop', 'items')])]);
    }
}
