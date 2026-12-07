@extends('layouts.app')

@section('title', 'Supplier Returns')

@section('breadcrumb')
    <li class="breadcrumb-item active">Supplier Returns</li>
@endsection

@section('content')
@php($isManager = auth()->user()?->isManager())
@php($badge = ['requested' => 'warning', 'approved' => 'info', 'rejected' => 'danger', 'dispatched' => 'primary', 'credited' => 'success'])
<div class="page-header">
    <h1><i class="fa-solid fa-rotate-left me-2 text-danger"></i>Supplier Returns &amp; Credits</h1>
    <p>Return accepted goods: request → manager approval → dispatch (stock leaves once) → supplier credit (posted to the ledger).</p>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="fa-solid fa-plus me-2"></i>Request a return</div>
            <div class="card-body">
                @if($receiptItems->isEmpty())
                    <p class="text-muted small mb-0">No accepted goods available to return. Goods appear here after a goods receipt.</p>
                @else
                    <form method="POST" action="{{ route('returns.store') }}">
                        @csrf
                        <label class="form-label small">Accepted receipt line</label>
                        <select name="goods_receipt_item_id" class="form-select mb-2" required>
                            @foreach($receiptItems as $item)
                                <option value="{{ $item->id }}" @selected(old('goods_receipt_item_id') == $item->id)>
                                    {{ $item->receipt->purchaseOrder->po_number }} · {{ $item->purchaseOrderItem->ingredient->name }}
                                    (up to {{ $item->returnableQuantity() }} {{ $item->purchaseOrderItem->ingredient->unit }})
                                </option>
                            @endforeach
                        </select>
                        <label class="form-label small">Quantity</label>
                        <input type="number" name="quantity" step="0.01" min="0.01" class="form-control mb-2" value="{{ old('quantity') }}" required>
                        <label class="form-label small">Reason</label>
                        <input name="reason" class="form-control mb-3" maxlength="255" placeholder="e.g. Quality below specification" value="{{ old('reason') }}" required>
                        <button class="btn btn-danger w-100">Request return</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="fa-solid fa-list me-2"></i>Returns</div>
            <div class="card-body">
                @forelse($returns as $r)
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between">
                            <div>
                                <b>#{{ $r->id }} · {{ number_format($r->quantity, 2) }} {{ $r->ingredient->unit }} {{ $r->ingredient->name }}</b>
                                <div class="small text-muted">{{ $r->supplier }} · {{ $r->purchaseOrder->po_number }} · {{ $r->reason }}</div>
                                <div class="small text-muted">Requested by {{ $r->requester->name ?? 'Unknown' }}, {{ $r->created_at->format('d M Y') }}
                                    · value ৳{{ number_format($r->expected_credit, 2) }}</div>
                                @if($r->manager_notes)<div class="small">Manager: "{{ $r->manager_notes }}"</div>@endif
                                @if($r->dispatched_at)<div class="small">Dispatched {{ $r->dispatched_at->format('d M Y, H:i') }}</div>@endif
                                @if($r->credited_at)<div class="small text-success">Credit ৳{{ number_format($r->credit_amount, 2) }} ({{ $r->credit_reference }}) on {{ $r->credited_at->format('d M Y') }}</div>@endif
                            </div>
                            <span class="badge bg-{{ $badge[$r->status] ?? 'secondary' }} align-self-start">{{ ucfirst($r->status) }}</span>
                        </div>

                        @if($r->status === 'requested' && $isManager)
                            <div class="d-flex gap-2 mt-2">
                                <form method="POST" action="{{ route('returns.approve', $r) }}" class="d-flex gap-2 flex-grow-1">@csrf
                                    <input name="manager_notes" class="form-control form-control-sm" placeholder="Notes (optional)">
                                    <button class="btn btn-sm btn-success">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('returns.reject', $r) }}" class="d-flex gap-2 flex-grow-1">@csrf
                                    <input name="manager_notes" class="form-control form-control-sm" placeholder="Reason (required)" required>
                                    <button class="btn btn-sm btn-outline-danger">Reject</button>
                                </form>
                            </div>
                        @elseif($r->status === 'approved')
                            <form method="POST" action="{{ route('returns.dispatch', $r) }}" class="mt-2">@csrf
                                <button class="btn btn-sm btn-primary"><i class="fa-solid fa-truck me-1"></i> Record dispatch to supplier</button>
                            </form>
                        @elseif($r->status === 'dispatched' && $isManager)
                            <form method="POST" action="{{ route('returns.credit', $r) }}" class="row g-2 mt-2">@csrf
                                <div class="col-md-4"><input type="number" step="0.01" min="0.01" name="credit_amount" class="form-control form-control-sm" value="{{ $r->expected_credit }}" required></div>
                                <div class="col-md-5"><input name="credit_reference" class="form-control form-control-sm" placeholder="Supplier credit note no." required></div>
                                <div class="col-md-3"><button class="btn btn-sm btn-success w-100">Confirm credit</button></div>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="text-center text-muted py-4">No returns yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
