@extends('layouts.app')

@section('title', 'Invoice Matching')

@section('breadcrumb')
    <li class="breadcrumb-item active">Invoice Matching</li>
@endsection

@section('content')
<div class="page-header">
    <h1><i class="fa-solid fa-scale-balanced me-2 text-primary"></i>Three-Way Invoice Matching</h1>
    <p>Invoice price is checked against the approved PO price; invoice quantity against the quantity accepted on goods receipts, minus anything already billed on an earlier payable invoice.</p>
</div>

<div class="card mb-4">
    <div class="card-header">Record an invoice</div>
    <div class="card-body">
        <form method="GET" action="{{ route('invoices.index') }}" class="d-flex gap-2 mb-3">
            <select class="form-select" name="order" onchange="this.form.submit()">
                <option value="">Select a delivered or reconciled order</option>
                @foreach($orders as $o)
                    <option value="{{ $o->id }}" @selected($selected?->id === $o->id)>{{ $o->po_number }} · {{ $o->supplier }} ({{ $o->status }})</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-outline-primary">Load</button></noscript>
        </form>

        @if($selected)
            <form method="POST" action="{{ route('invoices.store', $selected) }}">
                @csrf
                <div class="row g-2 mb-3">
                    <div class="col-md-4"><input class="form-control" name="invoice_number" placeholder="Invoice number" value="{{ old('invoice_number') }}" required></div>
                    <div class="col-md-3"><input class="form-control" type="date" name="invoice_date" max="{{ now()->toDateString() }}" value="{{ old('invoice_date', now()->toDateString()) }}" required></div>
                    <div class="col-md-5 small text-muted align-self-center">Supplier: {{ $selected->supplier }}</div>
                </div>
                <table class="table">
                    <thead><tr><th>Ingredient</th><th>Ordered</th><th>PO unit price</th><th>Invoiced quantity</th><th>Invoiced unit price</th></tr></thead>
                    <tbody>
                    @foreach($selected->items as $item)
                        <tr>
                            <td>{{ $item->ingredient->name }}</td>
                            <td>{{ $item->quantity }} {{ $item->ingredient->unit }}</td>
                            <td>৳{{ number_format($item->unit_cost, 2) }}</td>
                            <td><input class="form-control" type="number" step="0.01" min="0" name="lines[{{ $item->id }}][invoiced_quantity]" value="{{ old("lines.{$item->id}.invoiced_quantity") }}" required></td>
                            <td><input class="form-control" type="number" step="0.01" min="0" name="lines[{{ $item->id }}][invoiced_unit_price]" value="{{ old("lines.{$item->id}.invoiced_unit_price") }}" required></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <button class="btn btn-primary">Run three-way match</button>
            </form>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-header">Invoices</div>
    <div class="card-body">
        @forelse($invoices as $inv)
            <div class="border rounded p-3 mb-2">
                <div class="d-flex justify-content-between">
                    <div><b>{{ $inv->invoice_number }}</b> · {{ $inv->supplier }} · {{ $inv->purchaseOrder->po_number ?? '' }} · ৳{{ number_format($inv->total_amount, 2) }}</div>
                    <span class="badge bg-{{ $inv->isSettlementEligible() ? 'success' : 'danger' }}">{{ str_replace('_', ' ', $inv->match_status) }}{{ $inv->hasOpenDispute() ? ' · disputed' : '' }}</span>
                </div>
                <table class="table table-sm mt-2 mb-0">
                    <thead><tr><th>Ingredient</th><th>Accepted</th><th>Invoiced</th><th>PO price</th><th>Invoice price</th><th>Result</th></tr></thead>
                    <tbody>
                    @foreach($inv->match_results ?? [] as $r)
                        <tr>
                            <td>{{ $r['ingredient'] }}</td>
                            <td>
                                {{ $r['accepted'] }}
                                @if(($r['already_invoiced'] ?? 0) > 0)
                                    <div class="small text-muted">{{ $r['already_invoiced'] }} already billed · {{ $r['billable'] }} left to bill</div>
                                @endif
                            </td>
                            <td @class(['text-danger fw-bold' => !$r['quantity_match']])>{{ $r['invoiced'] }}</td>
                            <td>{{ number_format($r['po_price'], 2) }}</td>
                            <td @class(['text-danger fw-bold' => !$r['price_match']])>{{ number_format($r['invoice_price'], 2) }}</td>
                            <td>{{ $r['quantity_match'] && $r['price_match'] ? 'OK' : 'Mismatch' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <div class="text-center text-muted py-4">No invoices recorded.</div>
        @endforelse
    </div>
</div>
@endsection
