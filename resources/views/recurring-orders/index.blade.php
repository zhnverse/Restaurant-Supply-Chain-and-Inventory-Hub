@extends('layouts.app')

@section('title', 'Recurring Orders')

@section('breadcrumb')
    <li class="breadcrumb-item active">Recurring Orders</li>
@endsection

@section('content')
@php($isManager = auth()->user()?->isManager())
@php($lines = old('items', $editing?->items ?? []))
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h1><i class="fa-solid fa-calendar-days me-2 text-primary"></i>Recurring Purchase Schedules</h1>
        <p>Weekly or monthly supply orders. A draft purchase order is created when a schedule is due (checked daily at 00:05).</p>
    </div>
    @if($isManager)
        <form method="POST" action="{{ route('recurring-orders.run') }}">@csrf
            <button class="btn btn-success"><i class="fa-solid fa-play me-1"></i> Generate due drafts now</button>
        </form>
    @endif
</div>

@if($isManager)
    <div class="card mb-4">
        <div class="card-header">{{ $editing ? "Edit schedule #{$editing->id}" : 'New schedule' }}</div>
        <div class="card-body">
            <form method="POST" action="{{ $editing ? route('recurring-orders.update', $editing) : route('recurring-orders.store') }}">
                @csrf
                @if($editing) @method('PUT') @endif
                <div class="row g-2 mb-3">
                    <div class="col-md-4"><input class="form-control" name="supplier" placeholder="Supplier" value="{{ old('supplier', $editing?->supplier) }}" required></div>
                    <div class="col-md-3">
                        <select class="form-select" name="frequency">
                            @foreach(\App\Models\RecurringOrderSchedule::FREQUENCIES as $f)
                                <option value="{{ $f }}" @selected(old('frequency', $editing?->frequency) === $f)>{{ ucfirst($f) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3"><input type="date" class="form-control" name="next_run_at" value="{{ old('next_run_at', $editing?->next_run_at?->toDateString()) }}" required></div>
                </div>
                <p class="small text-muted mb-1">Ingredient lines (leave unused rows empty)</p>
                @for($i = 0; $i < max(4, count($lines)); $i++)
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <select class="form-select" name="items[{{ $i }}][ingredient_id]">
                                <option value="">—</option>
                                @foreach($ingredients as $ing)
                                    <option value="{{ $ing->id }}" @selected(($lines[$i]['ingredient_id'] ?? null) == $ing->id)>{{ $ing->name }} ({{ $ing->unit }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3"><input class="form-control" type="number" min="0.01" step="0.01" name="items[{{ $i }}][quantity]" placeholder="Quantity" value="{{ $lines[$i]['quantity'] ?? '' }}"></div>
                    </div>
                @endfor
                <button class="btn btn-primary mt-2">{{ $editing ? 'Save changes' : 'Create schedule' }}</button>
                @if($editing)<a href="{{ route('recurring-orders.index') }}" class="btn btn-link mt-2">Cancel</a>@endif
            </form>
        </div>
    </div>
@endif

<div class="card">
    <div class="card-body p-0">
        <table class="table mb-0">
            <thead><tr><th>#</th><th>Supplier</th><th>Frequency</th><th>Items</th><th>Next run</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @php($names = $ingredients->pluck('name', 'id'))
            @forelse($schedules as $s)
                <tr>
                    <td>{{ $s->id }}</td>
                    <td>{{ $s->supplier }}</td>
                    <td>{{ ucfirst($s->frequency) }}</td>
                    <td class="small">@foreach($s->items as $line){{ $names[$line['ingredient_id']] ?? 'Removed ingredient' }} × {{ $line['quantity'] }}<br>@endforeach</td>
                    <td>{{ $s->next_run_at->format('d M Y') }} @if($s->isDue())<span class="badge bg-warning text-dark">Due</span>@endif</td>
                    <td><span class="badge bg-{{ $s->is_active ? 'success' : 'secondary' }}">{{ $s->is_active ? 'Active' : 'Paused' }}</span></td>
                    <td class="text-nowrap">
                        @if($isManager)
                            <a href="{{ route('recurring-orders.index', ['edit' => $s->id]) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form method="POST" action="{{ route('recurring-orders.toggle', $s) }}" class="d-inline">@csrf
                                <button class="btn btn-sm btn-outline-secondary">{{ $s->is_active ? 'Pause' : 'Resume' }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No schedules yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
