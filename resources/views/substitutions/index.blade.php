@extends('layouts.app')

@section('title', 'Ingredient Substitution')

@section('breadcrumb')
    <li class="breadcrumb-item active">Ingredient Substitution</li>
@endsection

@section('content')
@php($isManager = auth()->user()?->isManager())
<div class="page-header">
    <h1><i class="fa-solid fa-right-left me-2 text-warning"></i>Ingredient Substitution</h1>
    <p>When a sale is short of an ingredient, use an approved substitute after manager approval.</p>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header"><i class="fa-solid fa-magnifying-glass me-2"></i>Check a sale for shortages</div>
            <div class="card-body">
                <form method="GET" action="{{ route('substitutions.index') }}" class="row g-2">
                    <div class="col-8">
                        <select name="dish_id" class="form-select" required>
                            <option value="">Select dish</option>
                            @foreach($dishes as $dish)
                                <option value="{{ $dish->id }}" @selected(request('dish_id') == $dish->id)>{{ $dish->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-4">
                        <input type="number" name="quantity" min="1" max="100" class="form-control" value="{{ request('quantity', 1) }}" required>
                    </div>
                    <div class="col-12"><button class="btn btn-outline-primary w-100">Check stock</button></div>
                </form>

                @if($plan !== null)
                    <hr>
                    @if(empty($plan))
                        <div class="alert alert-success mb-0">Enough stock for {{ request('quantity') }} × {{ $planDish->name }}. Record it from the POS page.</div>
                    @else
                        <table class="table table-sm">
                            <thead><tr><th>Short ingredient</th><th>Shortage</th><th>Substitute</th></tr></thead>
                            <tbody>
                            @foreach($plan as $line)
                                <tr>
                                    <td>{{ $line['ingredient'] }}</td>
                                    <td>{{ number_format($line['shortage'], 2) }} {{ $line['unit'] }}</td>
                                    <td>
                                        @if($line['rule'])
                                            {{ number_format($line['substitute_quantity'], 2) }} {{ $line['rule']->substitute->unit }} {{ $line['rule']->substitute->name }}
                                        @else
                                            <span class="text-danger">No substitute with enough stock</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                        @if(collect($plan)->every(fn ($l) => $l['rule'] !== null))
                            <form method="POST" action="{{ route('substitutions.requests.store') }}">
                                @csrf
                                <input type="hidden" name="dish_id" value="{{ $planDish->id }}">
                                <input type="hidden" name="quantity" value="{{ request('quantity') }}">
                                <button class="btn btn-warning w-100">Request manager approval</button>
                            </form>
                        @endif
                    @endif
                @endif
            </div>
        </div>

        @if($isManager)
            <div class="card">
                <div class="card-header"><i class="fa-solid fa-sliders me-2"></i>Add or update a substitution rule</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('substitutions.rules.store') }}" class="row g-2">
                        @csrf
                        <div class="col-6">
                            <label class="form-label small">Ingredient</label>
                            <select name="ingredient_id" class="form-select" required>
                                @foreach($ingredients as $ing)<option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>@endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Substitute</label>
                            <select name="substitute_ingredient_id" class="form-select" required>
                                @foreach($ingredients as $ing)<option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>@endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Substitute units per 1 unit</label>
                            <input type="number" name="conversion_ratio" step="0.01" min="0.01" max="100" class="form-control" value="1" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Notes</label>
                            <input name="notes" class="form-control" maxlength="255">
                        </div>
                        <div class="col-12"><button class="btn btn-primary w-100">Save rule</button></div>
                    </form>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header"><i class="fa-solid fa-list me-2"></i>Approved alternatives</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Ingredient</th><th>Substitute</th><th>Ratio</th><th>Status</th>@if($isManager)<th></th>@endif</tr></thead>
                    <tbody>
                    @forelse($rules as $rule)
                        <tr>
                            <td>{{ $rule->ingredient->name }}</td>
                            <td>{{ $rule->substitute->name }}</td>
                            <td>1 {{ $rule->ingredient->unit }} = {{ rtrim(rtrim(number_format($rule->conversion_ratio, 4), '0'), '.') }} {{ $rule->substitute->unit }}</td>
                            <td><span class="badge bg-{{ $rule->is_active ? 'success' : 'secondary' }}">{{ $rule->is_active ? 'Active' : 'Disabled' }}</span></td>
                            @if($isManager)
                                <td>
                                    <form method="POST" action="{{ route('substitutions.rules.toggle', $rule) }}">@csrf
                                        <button class="btn btn-sm btn-outline-secondary">{{ $rule->is_active ? 'Disable' : 'Enable' }}</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No substitution rules yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="fa-solid fa-clipboard-check me-2"></i>Substitution requests</div>
            <div class="card-body">
                @forelse($requests as $sr)
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between">
                            <div>
                                <b>#{{ $sr->id }} · {{ $sr->dish_quantity }} × {{ $sr->dish->name }}</b>
                                <div class="small text-muted">Requested by {{ $sr->requester->name ?? 'Unknown' }}, {{ $sr->created_at->format('d M Y, H:i') }}</div>
                            </div>
                            <span class="badge bg-{{ ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$sr->status] }} align-self-start">{{ ucfirst($sr->status) }}</span>
                        </div>
                        <ul class="small mb-2 mt-2">
                            @foreach($sr->items as $item)
                                <li>{{ number_format($item->shortage_quantity, 2) }} {{ $item->ingredient->unit }} {{ $item->ingredient->name }}
                                    → {{ number_format($item->substitute_quantity, 2) }} {{ $item->substitute->unit }} {{ $item->substitute->name }}</li>
                            @endforeach
                        </ul>
                        @if($sr->decided_at)
                            <div class="small text-muted">{{ ucfirst($sr->status) }} by {{ $sr->decider->name ?? 'Manager' }}, {{ $sr->decided_at->format('d M Y, H:i') }}
                                @if($sr->manager_notes) — "{{ $sr->manager_notes }}" @endif
                                @if($sr->sale_id) · Sale #{{ $sr->sale_id }} @endif
                            </div>
                        @endif
                        @if($sr->isPending() && $isManager)
                            <div class="d-flex gap-2 mt-2">
                                <form method="POST" action="{{ route('substitutions.requests.approve', $sr) }}" class="d-flex gap-2 flex-grow-1">@csrf
                                    <input name="manager_notes" class="form-control form-control-sm" placeholder="Notes (optional)">
                                    <button class="btn btn-sm btn-success">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('substitutions.requests.reject', $sr) }}" class="d-flex gap-2 flex-grow-1">@csrf
                                    <input name="manager_notes" class="form-control form-control-sm" placeholder="Reason (required)" required>
                                    <button class="btn btn-sm btn-outline-danger">Reject</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="text-center text-muted py-4">No substitution requests yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
