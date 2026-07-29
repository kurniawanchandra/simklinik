<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRevenueRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user || !$user->is_approved) {
            return false;
        }

        return $user->email === 'admin@simklinik.com' 
            || $user->hasRole('super_admin') 
            || $user->can('create revenue');
    }

    public function rules(): array
    {
        return [
            'transaction_date' => 'required|date|before_or_equal:today',
            'unit' => 'required|in:outpatient,inpatient,pharmacy',
            'poly_name' => 'nullable|string|max:100',
            'payment_method' => 'required|in:cash,transfer,qris,bpjs,insurance',
            'patient_name' => 'nullable|string|max:150',
            'patient_number' => 'nullable|string|max:30',
            'service_description' => 'required|string|max:1000',
            'total_amount' => 'required|numeric|min:1000|max:999999999',
            'insurance_claim_number' => 'nullable|string|max:50',
            'insurance_claim_date' => 'nullable|date',
        ];
    }

    public function messages(): array
    {
        return [
            'transaction_date.before_or_equal' => 'Tanggal transaksi tidak boleh lebih dari hari ini.',
            'total_amount.min' => 'Jumlah minimal transaksi adalah Rp 1.000.',
        ];
    }
}
