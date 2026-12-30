<?php

namespace App\Http\Requests;

use App\Models\Loan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $loan = $this->route('loan');

        if (! $user || ! $loan instanceof Loan) {
            return false;
        }

        return match ($this->input('action')) {
            'cancel' => $loan->user_id === $user->id,
            'approve', 'reject', 'return' => $user->role === 'admin',
            default => true,
        };
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['approve', 'reject', 'cancel', 'return'])],
            'reason' => ['required_if:action,reject', 'nullable', 'string', 'max:255'],
        ];
    }
}