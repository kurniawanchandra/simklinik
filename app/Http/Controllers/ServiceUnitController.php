<?php
namespace App\Http\Controllers;

use App\Models\Polyclinic;
use App\Models\ServiceUnit;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Str;

class ServiceUnitController extends Controller
{
    public function index(): Response
    {
        $units = ServiceUnit::with('polyclinics')->orderBy('name')->get();
        return Inertia::render('Master/ServiceUnits/Index', ['serviceUnits' => $units]);
    }

    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'jasmed_doctor_pct' => 'required|numeric|min:0|max:100',
            'jasmed_nurse_pct' => 'required|numeric|min:0|max:100',
            'operational_pct' => 'required|numeric|min:0|max:100',
        ]);

        $data['code'] = Str::slug($data['name'], '_');

        ServiceUnit::create($data);
        return back()->with('success', 'Unit Layanan baru berhasil ditambahkan.');
    }

    public function update(Request $request, ServiceUnit $serviceUnit): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'jasmed_doctor_pct' => 'required|numeric|min:0|max:100',
            'jasmed_nurse_pct' => 'required|numeric|min:0|max:100',
            'operational_pct' => 'required|numeric|min:0|max:100',
            'is_active' => 'required|boolean',
        ]);

        $serviceUnit->update($data);
        return back()->with('success', 'Unit Layanan berhasil diperbarui.');
    }

    public function destroy(ServiceUnit $serviceUnit): \Illuminate\Http\RedirectResponse
    {
        $serviceUnit->update(['is_active' => false]);
        return back()->with('success', 'Unit Layanan dinonaktifkan.');
    }

    // Polyclinic CRUD
    public function storePoly(Request $request, ServiceUnit $serviceUnit): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate(['name' => 'required|string|max:100']);
        $serviceUnit->polyclinics()->create([
            'name' => $data['name'],
            'code' => Str::slug($data['name'], '_'),
        ]);
        return back()->with('success', 'Poli Klinik berhasil ditambahkan.');
    }

    public function updatePoly(Request $request, Polyclinic $polyclinic): \Illuminate\Http\RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'is_active' => 'sometimes|boolean',
            'service_unit_id' => 'sometimes|exists:service_units,id',
        ]);

        if (isset($data['name'])) {
            $data['code'] = Str::slug($data['name'], '_');
        }

        $polyclinic->update($data);
        return back()->with('success', 'Poli Klinik berhasil diperbarui.');
    }

    public function destroyPoly(Polyclinic $polyclinic): \Illuminate\Http\RedirectResponse
    {
        $polyclinic->delete();
        return back()->with('success', 'Poli Klinik berhasil dihapus.');
    }
}
