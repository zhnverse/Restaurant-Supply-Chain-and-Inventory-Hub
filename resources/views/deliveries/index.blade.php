@extends('layouts.app')

@section('title', 'Deliveries')

@section('breadcrumb')
    <li class="breadcrumb-item active">Deliveries</li>
@endsection

@section('content')
<div class="page-header">
    <h1><i class="fa-solid fa-truck me-2 text-primary"></i>Delivery Assignment &amp; Proof</h1>
    <p>Assign dispatched orders to a delivery person. A delivery photo marks the order delivered; stock changes only when the restaurant records the goods receipt.</p>
</div>

<div class="card mb-4">
    <div class="card-header">Assign a dispatched order</div>
    <div class="card-body">
        @if($orders->isEmpty())
            <p class="text-muted small mb-0">No dispatched orders waiting for a delivery person.</p>
        @else
            <form method="POST" action="{{ route('deliveries.store') }}" class="row g-2">
                @csrf
                <div class="col-md-5">
                    <select class="form-select" name="purchase_order_id">
                        @foreach($orders as $o)<option value="{{ $o->id }}">{{ $o->po_number }} · {{ $o->supplier }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3"><input class="form-control" name="delivery_person" placeholder="Delivery person" required></div>
                <div class="col-md-2"><input class="form-control" name="phone" placeholder="Phone"></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Assign</button></div>
            </form>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-header">Assignments</div>
    <div class="card-body">
        @forelse($assignments as $a)
            <div class="border rounded p-3 mb-2">
                <div class="d-flex justify-content-between">
                    <div><b>{{ $a->purchaseOrder->po_number }}</b> · {{ $a->delivery_person }} {{ $a->phone ? '· ' . $a->phone : '' }}
                        <div class="small text-muted">Assigned {{ $a->assigned_at?->format('d M Y, H:i') }}</div></div>
                    <span class="badge bg-{{ $a->isOpen() ? 'warning text-dark' : 'success' }} align-self-start">{{ ucfirst($a->status) }}</span>
                </div>
                @foreach($a->proofs as $proof)
                    <div class="small mt-2">Delivered {{ $proof->delivered_at->format('d M Y, H:i') }} {{ $proof->notes ? '— ' . $proof->notes : '' }}
                        @if($proof->file_path)<a href="{{ asset('storage/' . $proof->file_path) }}" target="_blank">View photo</a>@endif</div>
                @endforeach
                @if($a->isOpen())
                    <form class="row g-2 mt-2" method="POST" enctype="multipart/form-data" action="{{ route('deliveries.proof', $a) }}">@csrf
                        <div class="col-md-5"><input class="form-control" type="file" name="proof" accept="image/*" required></div>
                        <div class="col-md-5"><input class="form-control" name="notes" placeholder="Received by / notes"></div>
                        <div class="col-md-2"><button class="btn btn-success w-100">Submit proof</button></div>
                    </form>
                @endif
            </div>
        @empty
            <div class="text-center text-muted py-4">No assignments yet.</div>
        @endforelse
    </div>
</div>
@endsection
