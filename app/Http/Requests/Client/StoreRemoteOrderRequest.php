<?php

namespace App\Http\Requests\Client;

use Illuminate\Validation\Rule;

/** Order placed from outside the restaurant: the team must be able to call the customer back. */
class StoreRemoteOrderRequest extends StoreOrderRequest
{
    public const PHONE = 'regex:/^\+?[0-9 .-]{8,20}$/';

    public function rules(): array
    {
        return parent::rules() + [
            'type' => ['required', Rule::in(['takeaway', 'delivery'])],
            'customer_name' => 'required|string|max:80',
            'customer_phone' => ['required', 'string', self::PHONE],
            'delivery_zone_id' => 'required_if:type,delivery|nullable|integer',
            'delivery_address' => 'required_if:type,delivery|nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_phone.regex' => 'Entrez un numéro de téléphone valide.',
            'delivery_zone_id.required_if' => 'Choisissez une zone de livraison.',
            'delivery_address.required_if' => 'Indiquez où livrer la commande.',
        ];
    }
}
