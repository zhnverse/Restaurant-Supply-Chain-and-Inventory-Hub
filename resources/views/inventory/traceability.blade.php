@extends('layouts.app')

@section('title', 'Stock Traceability')

@section('breadcrumb')
    <li class="breadcrumb-item active">Stock Traceability</li>
@endsection

@section('content')
<div class="page-header">
    <h1><i class="fa-solid fa-route me-2 text-primary"></i>Stock Movement Traceability</h1>
    <p>Rebuild an ingredient's or batch's stock history from receipts, sales, waste, returns and count adjustments.</p>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('inventory.traceability') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Ingredient</label>
                <select name="ingredient_id" class="form-select" onchange="this.form.batch_id.value=''; this.form.submit()">
                    @foreach($ingredients as $ing)
                        <option value="{{ $ing->id }}" @selected($ingredient && $ingredient->id === $ing->id)>{{ $ing->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Batch (optional)</label>
                <select name="batch_id" class="form-select">
                    <option value="">All batches and unbatched stock</option>
                    @foreach($batches as $batch)
                        <option value="{{ $batch->id }}" @selected(($filters['batch_id'] ?? null) == $batch->id)>{{ $batch->batch_number }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">From</label>
                <input type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">To</label>
                <input type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}">
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100"><i class="fa-solid fa-filter me-1"></i> Show history</button>
            </div>
        </form>
    </div>
</div>

@if(!$ingredient)
    <div class="card"><div class="card-body text-center text-muted py-5">No ingredients yet.</div></div>
@else
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="card text-center p-3">
            <div style="font-size:1.5rem;font-weight:800;color:#64748b;">{{ number_format($history['opening'], 2) }}</div>
            <div class="text-muted small mt-1">Opening balance ({{ $ingredient->unit }})</div>
        </div></div>
        <div class="col-6 col-md-3"><div class="card text-center p-3">
            <div style="font-size:1.5rem;font-weight:800;color:#10b981;">+{{ number_format($history['total_in'], 2) }}</div>
            <div class="text-muted small mt-1">Stock in</div>
        </div></div>
        <div class="col-6 col-md-3"><div class="card text-center p-3">
            <div style="font-size:1.5rem;font-weight:800;color:#ef4444;">{{ number_format($history['total_out'], 2) }}</div>
            <div class="text-muted small mt-1">Stock out</div>
        </div></div>
        <div class="col-6 col-md-3"><div class="card text-center p-3">
            <div style="font-size:1.5rem;font-weight:800;color:#3b82f6;">{{ number_format($history['closing'], 2) }}</div>
            <div class="text-muted small mt-1">Closing balance ({{ $ingredient->unit }})</div>
        </div></div>
    </div>

    @if(empty($filters['batch_id']) && empty($filters['to']) && abs($history['closing'] - (float) $ingredient->current_stock) >= 0.01)
        <div class="alert alert-warning">
            The movement log adds up to {{ number_format($history['closing'], 2) }} but recorded stock is
            {{ number_format($ingredient->current_stock, 2) }} {{ $ingredient->unit }}. Some stock was changed outside the logged workflows.
        </div>
    @endif

    <div class="card">
        <div class="card-body p-0">
            @if($history['movements']->isEmpty())
                <div class="text-center py-5 text-muted">No movements in this period.</div>
            @else
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Date</th><th>Movement</th><th>Batch</th><th class="text-end">Change</th>
                            <th class="text-end">Balance</th><th>Source record</th><th>By</th><th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($history['movements'] as $m)
                            <tr>
                                <td class="small">{{ $m->created_at->format('d M Y, H:i') }}</td>
                                <td><span class="badge bg-light text-dark">{{ $m->type_label }}</span></td>
                                <td class="small">{{ $m->batch->batch_number ?? '—' }}</td>
                                <td class="text-end fw-semibold {{ $m->quantity >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $m->quantity >= 0 ? '+' : '' }}{{ number_format($m->quantity, 2) }}
                                </td>
                                <td class="text-end">{{ number_format($m->running_balance, 2) }}</td>
                                <td class="small">{{ $m->source_label }}</td>
                                <td class="small">{{ $m->user->name ?? 'System' }}</td>
                                <td class="small text-muted">{{ $m->notes }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
@endif
@endsection
