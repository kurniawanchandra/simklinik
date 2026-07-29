<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user || !$user->is_approved) {
            return false;
        }

        return $user->email === 'admin@simklinik.com' 
            || $user->hasRole('super_admin') 
            || $user->can('manage employees');
    }

    public function rules(): array
    {
        $employeeId = $this->route('employee')?->id;
        return [
            'name' => 'required|string|max:150',
            'nik' => 'required|string|max:20|unique:employees,nik,' . $employeeId,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:male,female',
            'position' => 'required|in:doctor,nurse,midwife,pharmacist,admin,general',
            'department' => 'nullable|string|max:100',
            'join_date' => 'required|date',
            'employment_type' => 'required|in:permanent,contract,freelance',
            'basic_salary' => 'required|numeric|min:0',
            'position_allowance' => 'nullable|numeric|min:0',
            'bank_name' => 'nullable|string|max:50',
            'bank_account_number' => 'nullable|string|max:30',
            'bank_account_name' => 'nullable|string|max:100',
        ];
    }
}
