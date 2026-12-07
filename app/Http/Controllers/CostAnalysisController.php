<?php

namespace App\Http\Controllers;

use App\Services\RecipeCostService;
use Illuminate\Http\Request;

/** F13: Recipe cost and margin analysis. */
class CostAnalysisController extends Controller
{
    public function __construct(private RecipeCostService $service) {}

    public function index()
    {
        $rows = $this->service->analyse();

        return view('analysis.margins', [
            'rows'       => $rows,
            'target'     => $this->service->target(),
            'belowCount' => $rows->where('below_target', true)->count(),
        ]);
    }

    public function updateTarget(Request $request)
    {
        $data = $request->validate(['margin_target_percent' => 'required|numeric|min:0|max:100']);
        $this->service->setTarget((float) $data['margin_target_percent']);

        return back()->with('success', "Margin target set to {$data['margin_target_percent']}%.");
    }
}
