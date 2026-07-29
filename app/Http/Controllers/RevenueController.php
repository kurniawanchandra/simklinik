<?php
namespace App\Http\Controllers;

use App\Http\Requests\StoreRevenueRequest;
use App\Models\Revenue;
use App\Services\RevenueService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RevenueController extends Controller
{
    public function __construct(private RevenueService $service) {}

    public function index(Request $request): Response
    {
        $revenues = Revenue::with('createdBy')
            ->when($request->search, fn($q) => $q->where('reference_number', 'like', "%{$request->search}%")
                ->orWhere('patient_name', 'like', "%{$request->search}%"))
            ->when($request->unit, fn($q) => $q->where('unit', $request->unit))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->date_from, fn($q) => $q->where('transaction_date', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->where('transaction_date', '<=', $request->date_to))
            ->latest('transaction_date')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('Revenue/Index', [
            'revenues' => $revenues,
            'filters' => $request->only(['search', 'unit', 'status', 'date_from', 'date_to']),
            'summary' => [
                'total_draft' => Revenue::where('status', 'draft')->sum('total_amount'),
                'total_posted' => Revenue::where('status', 'posted')->sum('total_amount'),
            ],
            'serviceUnits' => \App\Models\ServiceUnit::with(['polyclinics' => fn($q) => $q->where('is_active', true)])
                ->where('is_active', true)->get(),
        ]);
    }

    public function store(StoreRevenueRequest $request): \Illuminate\Http\RedirectResponse
    {
        $revenue = $this->service->createRevenue($request->validated());
        return redirect()->route('revenues.index')->with('success', "Pendapatan {$revenue->reference_number} berhasil disimpan.");
    }

    public function post(Revenue $revenue): \Illuminate\Http\RedirectResponse
    {
        $this->service->postRevenue($revenue);
        return back()->with('success', "Pendapatan {$revenue->reference_number} berhasil di-post dan jurnal ter-generate.");
    }

    public function destroy(Revenue $revenue): \Illuminate\Http\RedirectResponse
    {
        if ($revenue->status === 'posted') {
            return back()->with('error', 'Pendapatan yang sudah di-post tidak dapat dihapus. Gunakan fitur Void.');
        }
        $revenue->delete();
        return redirect()->route('revenues.index')->with('success', 'Pendapatan berhasil dihapus.');
    }
}
