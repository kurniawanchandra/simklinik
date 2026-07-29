<?php
namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeRequest;
use App\Models\Employee;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeController extends Controller
{
    public function index(Request $request): Response
    {
        $employees = Employee::when($request->search, fn($q) => $q->where('name', 'like', "%{$request->search}%")
                ->orWhere('employee_number', 'like', "%{$request->search}%"))
            ->when($request->position, fn($q) => $q->where('position', $request->position))
            ->when($request->status !== null, fn($q) => $q->where('is_active', $request->status === 'active'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('HR/Employees/Index', [
            'employees' => $employees,
            'filters' => $request->only(['search', 'position', 'status']),
        ]);
    }

    public function store(StoreEmployeeRequest $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validated();
        // Auto-generate employee number
        $count = Employee::withTrashed()->count() + 1;
        $data['employee_number'] = 'EMP-' . str_pad($count, 3, '0', STR_PAD_LEFT);
        Employee::create($data);
        return redirect()->route('employees.index')->with('success', 'Data karyawan berhasil disimpan.');
    }

    public function update(StoreEmployeeRequest $request, Employee $employee): \Illuminate\Http\RedirectResponse
    {
        $employee->update($request->validated());
        return redirect()->route('employees.index')->with('success', 'Data karyawan berhasil diperbarui.');
    }

    public function destroy(Employee $employee): \Illuminate\Http\RedirectResponse
    {
        $employee->update(['is_active' => false]);
        $employee->delete();
        return redirect()->route('employees.index')->with('success', 'Karyawan berhasil dinonaktifkan.');
    }
}
