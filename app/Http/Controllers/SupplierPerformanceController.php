<?php

namespace App\Http\Controllers;

use App\Services\SupplierPerformanceService;
use Illuminate\Http\Request;

/**
 * F19: Supplier performance evaluation.
 */
class SupplierPerformanceController extends Controller
{
    public function __construct(private SupplierPerformanceService $service) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'supplier' => 'nullable|string|max:255',
            'from'     => 'nullable|date',
            'to'       => 'nullable|date|after_or_equal:from',
        ]);

        return view('analytics.suppliers', [
            'rows'      => $this->service->evaluate($filters['supplier'] ?? null, $filters['from'] ?? null, $filters['to'] ?? null),
            'suppliers' => $this->service->suppliers(),
            'filters'   => $filters,
        ]);
    }
}
