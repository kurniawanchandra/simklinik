<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user || !$user->is_approved) {
            return false;
        }

        return $user->email === 'admin@simklinik.com' 
            || $user->hasRole('super_admin') 
            || $user->can('create expense');
    }

    public function rules(): array
    {
        return [
            'transaction_date' => 'required|date|before_or_equal:today',
            'expense_category' => 'required|in:medicine,bmhp,operational,maintenance,salary,other',
            'vendor_name' => 'nullable|string|max:150',
            'description' => 'required|string|max:1000',
            'amount' => 'required|numeric|min:100|max:999999999',
            'payment_method' => 'required|in:cash,transfer,petty_cash',
            'receipt_number' => 'nullable|string|max:50',
            'chart_of_account_id' => 'nullable|exists:chart_of_accounts,id',
        ];
    }
}
