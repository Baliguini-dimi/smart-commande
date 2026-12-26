<?php

namespace App\Http\Requests\Gerant;

use App\Enums\OrderType;
use App\Http\Requests\Client\StoreOrderRequest;
use Illuminate\Validation\Rule;

/** Order taken by a member of the team. */
class StoreCounterOrderRequest extends StoreOrderRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'type' => ['required', Rule::enum(OrderType::class)],
            'table_id' => 'required_if:type,dine_in|nullable|integer',
            'customer_name' => 'nullable|string|max:80',
            'customer_phone' => 'required_if:type,delivery|nullable|string|max:20',
            'delivery_zone_id' => 'required_if:type,delivery|nullable|integer',
            'delivery_address' => 'required_if:type,delivery|nullable|string|max:255',
        ];
    }
}
