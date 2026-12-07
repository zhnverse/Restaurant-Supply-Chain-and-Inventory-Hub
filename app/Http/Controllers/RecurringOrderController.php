<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\RecurringOrderSchedule;
use App\Services\RecurringOrderService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** F8: Recurring purchase scheduling. */
class RecurringOrderController extends Controller
{
    public function __construct(private RecurringOrderService $service) {}

    public function index(Request $request)
    {
        $editing = $request->filled('edit') ? RecurringOrderSchedule::find($request->integer('edit')) : null;

        return view('recurring-orders.index', [
            'schedules'   => RecurringOrderSchedule::latest()->get(),
            'ingredients' => Ingredient::orderBy('name')->get(),
            'editing'     => $editing,
        ]);
    }

    public function store(Request $request)
    {
        $this->service->save($this->validated($request), $request->user()->id);

        return redirect()->route('recurring-orders.index')->with('success', 'Recurring schedule saved.');
    }

    public function update(Request $request, RecurringOrderSchedule $schedule)
    {
        $this->service->save($this->validated($request), $request->user()->id, $schedule);

        return redirect()->route('recurring-orders.index')->with('success', 'Recurring schedule updated.');
    }

    public function toggle(RecurringOrderSchedule $schedule)
    {
        $this->service->toggle($schedule);

        return back()->with('success', 'Schedule ' . ($schedule->is_active ? 'resumed' : 'paused') . '.');
    }

    public function runDue(Request $request)
    {
        $created = $this->service->generateDue($request->user()->id);

        return back()->with('success', 'Created ' . count($created) . ' due purchase order draft(s).');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'supplier'               => 'required|string|max:255',
            'frequency'              => ['required', Rule::in(RecurringOrderSchedule::FREQUENCIES)],
            'next_run_at'            => 'required|date',
            'items'                  => 'required|array|min:1',
            'items.*.ingredient_id'  => 'nullable|exists:ingredients,id',
            'items.*.quantity'       => 'nullable|numeric|min:0.01',
        ]);

        $complete = array_filter($data['items'], fn ($i) => !empty($i['ingredient_id']) && !empty($i['quantity']));
        if (!$complete) {
            throw ValidationException::withMessages(['items' => 'Add at least one ingredient with a quantity.']);
        }

        return $data;
    }
}
