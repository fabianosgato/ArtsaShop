<?php

namespace Modules\Review\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CustomerReviewStoreRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'entity' => ['required', 'string', 'in:product,brand'],
            'entity_pk_value' => ['required', 'integer', 'min:1'],
            'nickname' => ['required', 'string', 'max:128'],
            'title' => ['required', 'string', 'max:255'],
            'detail' => ['nullable', 'string', 'max:5000'],
            'rating' => ['required', 'integer', 'between:1,5'],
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
