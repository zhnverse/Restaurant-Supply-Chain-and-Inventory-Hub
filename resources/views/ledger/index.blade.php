@extends('layouts.app')

@section('title', 'Supplier Ledger')

@section('breadcrumb')
    <li class="breadcrumb-item active">Supplier Ledger</li>
@endsection

@section('content')
@php($isManager = auth()->user()?->isManager())
<div class="page-header">
    <h1><i class="fa-solid fa-book me-2 text-primary"></i>Supplier Account Ledger</h1>
    <p>Invoice charges, payments and return credits per supplier. Each document can be posted only once.</p>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header"><i class="fa-solid fa-scale-balanced me-2"></i>Outstanding balances (BDT)</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Supplier</th><th class="text-end">Charges</th><th class="text-end">Payments</th><th class="text-end">Credits</th><th class="text-end">Balance</th><th></th></tr></thead>
                    <tbody>
                    @forelse($balances as $row)
                        <tr @class(['table-active' => $supplier === $row->supplier])>
                            <td class="fw-semibold">{{ $row->supplier }}</td>
                            <td class="text-end">{{ number_format($row->charges, 2) }}</td>
                            <td class="text-end">{{ number_format($row->payments, 2) }}</td>
                            <td class="text-end">{{ number_format($row->credits, 2) }}</td>
                            <td class="text-end fw-bold {{ $row->balance > 0 ? 'text-danger' : 'text-success' }}">{{ number_format($row->balance, 2) }}</td>
                            <td><a href="{{ route('ledger.index', ['supplier' => $row->supplier]) }}" class="btn btn-sm btn-outline-primary">Statement</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Nothing posted yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($supplier)
            <div class="card">
                <div class="card-header"><i class="fa-solid fa-file-lines me-2"></i>Statement: {{ $supplier }}</div>
                <div class="card-body p-0">
                    <table class="table mb-0">
                        <thead><tr><th>Date</th><th>Type</th><th>Reference</th><th class="text-end">Amount</th><th class="text-end">Balance</th><th>By</th></tr></thead>
                        <tbody>
                        @forelse($statement as $entry)
                            <tr>
                                <td>{{ $entry->entry_date->format('d M Y') }}</td>
                                <td><span class="badge bg-light text-dark">{{ ucfirst($entry->entry_type) }}</span></td>
                                <td>{{ $entry->reference }}</td>
                                <td class="text-end {{ $entry->amount >= 0 ? 'text-danger' : 'text-success' }}">{{ number_format($entry->amount, 2) }}</td>
                                <td class="text-end">{{ number_format($entry->running_balance, 2) }}</td>
                                <td class="small">{{ $entry->recorder->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No entries for this supplier.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header"><i class="fa-solid fa-file-invoice-dollar me-2"></i>Invoices not yet charged</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>Invoice</th><th>Supplier</th><th class="text-end">Total</th><th>Match</th><th></th></tr></thead>
                    <tbody>
                    @forelse($unpostedInvoices as $inv)
                        <tr>
                            <td>{{ $inv->invoice_number }}</td>
                            <td>{{ $inv->supplier }}</td>
                            <td class="text-end">{{ number_format($inv->total_amount, 2) }}</td>
                            <td><span class="badge bg-{{ $inv->isSettlementEligible() ? 'success' : 'danger' }}">{{ $inv->match_status }}</span></td>
                            <td>
                                @if($isManager && $inv->isSettlementEligible())
                                    <form method="POST" action="{{ route('ledger.invoices.post', $inv) }}">@csrf
                                        <button class="btn btn-sm btn-primary">Post</button>
                                    </form>
                                @elseif(!$inv->isSettlementEligible())
                                    <span class="small text-muted">Blocked</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">All invoices posted.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($isManager)
            <div class="card">
                <div class="card-header"><i class="fa-solid fa-money-bill-wave me-2"></i>Record a payment</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('ledger.payments.store') }}">
                        @csrf
                        <label class="form-label small">Supplier</label>
                        <select name="supplier" class="form-select mb-2" required>
                            @foreach($balances as $row)
                                <option value="{{ $row->supplier }}" @selected((old('supplier') ?? $supplier) === $row->supplier)>{{ $row->supplier }} (owes ৳{{ number_format($row->balance, 2) }})</option>
                            @endforeach
                        </select>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small">Amount (BDT)</label>
                                <input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small">Date</label>
                                <input type="date" name="entry_date" class="form-control" value="{{ old('entry_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                            </div>
                        </div>
                        <label class="form-label small">Payment reference (cheque / transfer no.)</label>
                        <input name="reference" class="form-control mb-2" maxlength="100" value="{{ old('reference') }}" required>
                        <input name="notes" class="form-control mb-3" maxlength="255" placeholder="Notes (optional)" value="{{ old('notes') }}">
                        <button class="btn btn-success w-100" @disabled($balances->isEmpty())>Record payment</button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
