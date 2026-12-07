@extends('layouts.app')

@section('title', 'Supplier Performance')

@section('breadcrumb')
    <li class="breadcrumb-item active">Supplier Performance</li>
@endsection

@section('content')
<div class="page-header">
    <h1><i class="fa-solid fa-chart-column me-2 text-success"></i>Supplier Performance</h1>
    <p>On-time delivery and accepted-quantity rates from completed (delivered or reconciled) orders.</p>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('analytics.suppliers') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Supplier</label>
                <select name="supplier" class="form-select">
                    <option value="">All suppliers</option>
                    @foreach($suppliers as $name)
                        <option value="{{ $name }}" @selected(($filters['supplier'] ?? null) === $name)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Delivered from</label>
                <input type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Delivered to</label>
                <input type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}">
            </div>
            <div class="col-md-2"><button class="btn btn-primary w-100">Apply</button></div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Supplier</th><th class="text-end">Completed orders</th><th class="text-end">On time</th>
                    <th class="text-end">On-time rate</th><th class="text-end">Ordered qty</th><th class="text-end">Accepted qty</th>
                    <th class="text-end">Damaged / missing</th><th class="text-end">Accepted rate</th>
                </tr>
            </thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    <td class="fw-semibold">{{ $row['supplier'] }}</td>
                    <td class="text-end">{{ $row['completed_orders'] }}</td>
                    <td class="text-end">{{ $row['on_time_orders'] }} / {{ $row['orders_with_date'] }}</td>
                    <td class="text-end">{{ $row['on_time_rate'] === null ? 'No expected dates' : $row['on_time_rate'] . '%' }}</td>
                    <td class="text-end">{{ number_format($row['ordered_quantity'], 2) }}</td>
                    <td class="text-end">{{ number_format($row['accepted_quantity'], 2) }}</td>
                    <td class="text-end">{{ number_format($row['damaged_quantity'], 2) }} / {{ number_format($row['missing_quantity'], 2) }}</td>
                    <td class="text-end">{{ $row['accepted_rate'] === null ? 'No receipts' : $row['accepted_rate'] . '%' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-5">No completed orders match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer small text-muted">
        On-time rate counts only orders that had an expected delivery date (set when the order is approved).
        Accepted rate = accepted ÷ ordered quantity on goods receipts.
    </div>
</div>
@endsection
