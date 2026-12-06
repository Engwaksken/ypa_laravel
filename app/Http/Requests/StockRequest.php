<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'branch_id' => ['required_without:branch_ids', 'nullable', 'integer', 'exists:branches,id'],
            'branch_ids' => ['required_without:branch_id', 'array', 'min:1'],
            'branch_ids.*' => ['required', 'integer', 'distinct', 'exists:branches,id'],
            'quantity' => ['required', 'integer', 'min:0'],
            'unit_type' => ['nullable', 'string', 'max:50'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'expiry_date' => ['nullable', 'date'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
