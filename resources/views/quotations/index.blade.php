@extends('layouts.app')

@section('title', 'Supplier Quotations')

@section('breadcrumb')
    <li class="breadcrumb-item active">Supplier Quotations</li>
@endsection

@section('content')
@php($isManager = auth()->user()?->isManager())
<div class="page-header">
    <h1><i class="fa-solid fa-file-invoice me-2 text-primary"></i>Supplier Quotations</h1>
    <p>Open a procurement request, collect supplier quotations, compare totals and delivery dates, and award one.</p>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        @if($isManager)
            <div class="card mb-4">
                <div class="card-header"><i class="fa-solid fa-plus me-2"></i>New procurement request</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('procurement-requests.store') }}">
                        @csrf
                        <input class="form-control mb-2" name="title" placeholder="Request title" value="{{ old('title') }}" required>
                        <textarea class="form-control mb-2" name="details" rows="3" placeholder="Items and requirements">{{ old('details') }}</textarea>
                        <label class="form-label small">Delivery deadline</label>
                        <input type="date" class="form-control mb-3" name="delivery_deadline" min="{{ now()->toDateString() }}" value="{{ old('delivery_deadline') }}">
                        <button class="btn btn-primary w-100">Open request</button>
                    </form>
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-header"><i class="fa-solid fa-paper-plane me-2"></i>Submit a supplier quotation</div>
            <div class="card-body">
                @php($open = $requests->where('status', 'open'))
                @if($open->isEmpty())
                    <p class="small text-muted mb-0">No open requests.</p>
                @else
                    <form method="POST" action="{{ route('quotations.store') }}">
                        @csrf
                        <select class="form-select mb-2" name="procurement_request_id" required>
                            @foreach($open as $req)
                                <option value="{{ $req->id }}" @selected(old('procurement_request_id') == $req->id)>#{{ $req->id }} · {{ $req->title }}</option>
                            @endforeach
                        </select>
                        <input class="form-control mb-2" name="supplier" placeholder="Supplier name" value="{{ old('supplier') }}" required>
                        <input class="form-control mb-2" type="number" step="0.01" min="0.01" name="total_amount" placeholder="Quoted total (BDT)" value="{{ old('total_amount') }}" required>
                        <label class="form-label small">Promised delivery date</label>
                        <input class="form-control mb-2" type="date" name="delivery_date" min="{{ now()->toDateString() }}" value="{{ old('delivery_date') }}" required>
                        <textarea class="form-control mb-3" name="notes" rows="2" placeholder="Notes">{{ old('notes') }}</textarea>
                        <button class="btn btn-primary w-100">Submit quotation</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        @forelse($requests as $req)
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between">
                    <span><b>#{{ $req->id }} · {{ $req->title }}</b>
                        <span class="small text-muted ms-2">Deadline {{ $req->delivery_deadline?->format('d M Y') ?? 'not set' }}</span></span>
                    <span class="badge bg-{{ $req->isOpen() ? 'warning text-dark' : 'success' }}">{{ ucfirst($req->status) }}</span>
                </div>
                <div class="card-body p-0">
                    @if($req->details)<p class="small text-muted px-3 pt-2 mb-0">{{ $req->details }}</p>@endif
                    <table class="table mb-0">
                        <thead><tr><th>Supplier</th><th class="text-end">Total (BDT)</th><th>Delivery</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        @forelse($comparisons[$req->id] as $row)
                            @php($q = $row['quote'])
                            <tr @class(['table-success' => $q->status === 'awarded'])>
                                <td>{{ $q->supplier }} @if($q->notes)<div class="small text-muted">{{ $q->notes }}</div>@endif</td>
                                <td class="text-end">{{ number_format($q->total_amount, 2) }}
                                    @if($row['cheapest'])<span class="badge bg-success ms-1">Lowest</span>@endif</td>
                                <td>{{ $q->delivery_date?->format('d M Y') ?? '—' }}
                                    @if($row['fastest'])<span class="badge bg-info ms-1">Earliest</span>@endif</td>
                                <td>{{ str_replace('_', ' ', $q->status) }}</td>
                                <td>
                                    @if($isManager && $req->isOpen() && $q->status === 'submitted')
                                        <form method="POST" action="{{ route('quotations.award', $q) }}">@csrf
                                            <button class="btn btn-sm btn-success">Award</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">No quotations yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="card"><div class="card-body text-center text-muted py-5">No procurement requests yet.</div></div>
        @endforelse
    </div>
</div>
@endsection
