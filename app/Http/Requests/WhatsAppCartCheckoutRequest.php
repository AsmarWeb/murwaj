<?php

namespace App\Http\Requests;

use App\Models\Shop;
use Illuminate\Validation\Rule;

class WhatsAppCartCheckoutRequest extends StoreCheckoutRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $shop = $this->route('shop');

        if ($shop instanceof Shop) {
            $this->merge(['shop_id' => (int) $shop->getKey()]);
        }
    }

    public function rules(): array
    {
        return [
            'shop_id' => ['required', 'integer', 'min:1', 'exists:shops,id'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_phone' => ['required', 'string', 'regex:/^\+971[0-9]{8,9}$/D'],

            // Required by the service only when at least one selected item
            // needs delivery. Pickup-only baskets do not need an address.
            'emirate' => ['nullable', Rule::in([
                'abu_dhabi', 'dubai', 'sharjah', 'ajman',
                'umm_al_quwain', 'ras_al_khaimah', 'fujairah',
            ])],
            'city' => ['nullable', 'string', 'max:120'],
            'area' => ['nullable', 'string', 'max:120'],
            'address_line' => ['nullable', 'string', 'min:5', 'max:500'],
            'building' => ['nullable', 'string', 'max:120'],
            'unit' => ['nullable', 'string', 'max:60'],
            'landmark' => ['nullable', 'string', 'max:200'],
            'map_url' => ['nullable', 'string', 'url', 'max:2048'],
            'delivery_notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
