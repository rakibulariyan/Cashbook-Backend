<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CorrectLedgerEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
            'direction' => ['sometimes', 'string', 'in:GAVE,GOT,gave,got'],
            'amount' => ['sometimes', 'numeric', 'gt:0', 'regex:/^\d+(\.\d{1,2})?$/'],
            'entry_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_mode' => ['nullable', 'string', 'max:50'],
            'attachment_url' => ['nullable', 'string', 'url'],
        ];
    }
}
