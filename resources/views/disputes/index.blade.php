@extends('layouts.app')

@section('title', 'Invoice Disputes')

@section('breadcrumb')
    <li class="breadcrumb-item active">Invoice Disputes</li>
@endsection

@section('content')
<div class="page-header">
    <h1><i class="fa-solid fa-comments me-2 text-warning"></i>Invoice Disputes</h1>
    <p>Open a dispute against a recorded invoice. While it is open the invoice cannot be posted to the supplier ledger.</p>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Open a dispute</div>
            <div class="card-body">
                @if($invoices->isEmpty())
                    <p class="small text-muted mb-0">No invoices recorded yet. Record one on the Invoice Matching page.</p>
                @else
                    <form method="POST" action="{{ route('disputes.store') }}">
                        @csrf
                        <select class="form-select mb-2" name="supplier_invoice_id" required>
                            @foreach($invoices as $inv)
                                <option value="{{ $inv->id }}" @selected(old('supplier_invoice_id') == $inv->id)>{{ $inv->invoice_number }} · {{ $inv->supplier }} · {{ $inv->match_status }}</option>
                            @endforeach
                        </select>
                        <input class="form-control mb-2" name="subject" placeholder="Subject" value="{{ old('subject') }}" required>
                        <textarea class="form-control mb-3" name="description" rows="4" placeholder="What is wrong and what do you want the supplier to do?" required>{{ old('description') }}</textarea>
                        <button class="btn btn-warning w-100">Open dispute</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>#</th><th>Invoice</th><th>Supplier</th><th>Subject</th><th>Status</th><th>Opened</th><th></th></tr></thead>
                    <tbody>
                    @forelse($disputes as $d)
                        <tr>
                            <td>{{ $d->id }}</td>
                            <td>{{ $d->invoice_number }}</td>
                            <td>{{ $d->supplier }}</td>
                            <td>{{ $d->subject }}</td>
                            <td><span class="badge bg-{{ $d->isOpen() ? 'warning text-dark' : 'success' }}">{{ ucfirst($d->status) }}</span></td>
                            <td class="small">{{ $d->created_at->format('d M Y') }} · {{ $d->opener->name ?? '—' }}</td>
                            <td><a href="{{ route('disputes.show', $d) }}" class="btn btn-sm btn-outline-primary">Open thread</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No disputes.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
