<?php

namespace App\Http\Requests\Client;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => 'required|array|min:1|max:50',
            'items.*.dish_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1|max:20',
            'items.*.note' => 'nullable|string|max:200',
            'items.*.options' => 'nullable|array|max:20',
            'items.*.options.*' => 'integer',
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'client_note' => 'nullable|string|max:300',
        ];
    }
}
