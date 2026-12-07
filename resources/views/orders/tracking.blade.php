@extends('layouts.app')

@section('title', 'Order Tracking')

@section('breadcrumb')
    <li class="breadcrumb-item active">Order Tracking</li>
@endsection

@section('content')
<div class="page-header">
    <h1><i class="fa-solid fa-route me-2 text-info"></i>Order Status Tracking</h1>
    <p>Only the next step is allowed: Approved → Accepted → Packing → Dispatched → Delivered → Reconciled. Reconciled is set by the goods receipt.</p>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table mb-0">
            <thead><tr><th>Order</th><th>Supplier</th><th>Status</th><th>Timeline</th><th>Next step</th></tr></thead>
            <tbody>
            @forelse($orders as $order)
                @php($next = $order->nextStatus())
                <tr>
                    <td class="fw-semibold">{{ $order->po_number }}</td>
                    <td>{{ $order->supplier }}</td>
                    <td><span class="badge bg-light text-dark">{{ ucfirst($order->status) }}</span></td>
                    <td class="small">
                        @foreach($order->statusHistory as $h)
                            <div>{{ ucfirst($h->from_status ?? 'created') }} → {{ ucfirst($h->to_status) }}
                                <span class="text-muted">{{ $h->created_at->format('d M, H:i') }} · {{ $h->changer->name ?? 'System' }}</span>
                                @if($h->notes)<span class="text-muted">— {{ $h->notes }}</span>@endif</div>
                        @endforeach
                    </td>
                    <td>
                        @if($next && $next !== 'reconciled')
                            <form class="d-flex gap-2" method="POST" action="{{ route('order-tracking.update', $order) }}">@csrf
                                <input type="hidden" name="status" value="{{ $next }}">
                                <input class="form-control form-control-sm" name="notes" placeholder="Note (optional)">
                                <button class="btn btn-sm btn-primary text-nowrap">Mark {{ $next }}</button>
                            </form>
                        @elseif($next === 'reconciled')
                            <a href="{{ route('delivery-receipts.index') }}" class="btn btn-sm btn-outline-success">Record goods receipt</a>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No approved orders yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
