<?php

namespace Modules\Customers\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EditCustomerAddressRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // Edição (address_id é ignorado na criação)
            'address_id' => 'sometimes|integer',
            'cellphone' => 'required|string|max:20',
            'phone' => 'nullable|string|max:20',
            'postcode' => 'required|string|max:10',
            'region' => 'required|string|max:2',
            'street' => 'nullable|string|max:255',
            'number' => 'required|string|max:20',
            'complement' => 'nullable|string|max:255',
            'city' => 'required|string|max:255',
            'neighborhood' => 'required|string|max:255',
            'recipient_name' => 'nullable|string|max:255',
            'is_default_billing' => 'sometimes|boolean',
            'is_default_shipping' => 'sometimes|boolean',
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }
}
