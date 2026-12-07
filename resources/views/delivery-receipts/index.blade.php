@extends('layouts.app')

@section('title', 'Goods Receipts')

@section('breadcrumb')
    <li class="breadcrumb-item active">Goods Receipts</li>
@endsection

@section('content')
<div class="page-header">
    <h1><i class="fa-solid fa-box-open me-2 text-success"></i>Delivery Receipt &amp; Discrepancies</h1>
    <p>Compare delivered goods with the order. For each line, accepted + damaged + missing must equal the ordered quantity. Only accepted goods enter stock.</p>
</div>

@forelse($orders as $order)
    <div class="card mb-4">
        <div class="card-header"><b>{{ $order->po_number }}</b> · {{ $order->supplier }}
            <span class="small text-muted ms-2">delivered {{ $order->delivered_at?->format('d M Y, H:i') }}</span></div>
        <div class="card-body">
            <form method="POST" action="{{ route('delivery-receipts.store', $order) }}">
                @csrf
                <table class="table">
                    <thead><tr><th>Ingredient</th><th>Ordered</th><th>Accepted</th><th>Damaged</th><th>Missing</th><th>Expiry date</th></tr></thead>
                    <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td>{{ $item->ingredient->name }}</td>
                            <td>{{ $item->quantity }} {{ $item->ingredient->unit }}</td>
                            <td><input class="form-control" type="number" min="0" step="0.01" name="lines[{{ $item->id }}][accepted_quantity]" value="{{ old("lines.{$item->id}.accepted_quantity", $item->quantity) }}" required></td>
                            <td><input class="form-control" type="number" min="0" step="0.01" name="lines[{{ $item->id }}][damaged_quantity]" value="{{ old("lines.{$item->id}.damaged_quantity", 0) }}"></td>
                            <td><input class="form-control" type="number" min="0" step="0.01" name="lines[{{ $item->id }}][missing_quantity]" value="{{ old("lines.{$item->id}.missing_quantity", 0) }}"></td>
                            <td><input class="form-control" type="date" name="lines[{{ $item->id }}][expiry_date]" min="{{ now()->addDay()->toDateString() }}" value="{{ old("lines.{$item->id}.expiry_date") }}"></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <textarea class="form-control mb-3" name="notes" rows="2" placeholder="Discrepancy notes"></textarea>
                <button class="btn btn-success">Save goods receipt</button>
            </form>
        </div>
    </div>
@empty
    <div class="card mb-4"><div class="card-body text-muted">No delivered orders waiting for a receipt. Orders appear here after they are marked delivered.</div></div>
@endforelse

<div class="card">
    <div class="card-header">Recent receipts</div>
    <div class="card-body p-0">
        <table class="table mb-0">
            <thead><tr><th>Receipt</th><th>Order</th><th>Lines (accepted / damaged / missing)</th><th>Received</th></tr></thead>
            <tbody>
            @forelse($receipts as $r)
                <tr>
                    <td>{{ $r->receipt_number }}</td>
                    <td>{{ $r->purchaseOrder->po_number ?? '—' }}</td>
                    <td class="small">@foreach($r->items as $line){{ $line->purchaseOrderItem->ingredient->name ?? 'Item' }}: {{ $line->accepted_quantity }} / {{ $line->damaged_quantity }} / {{ $line->missing_quantity }}<br>@endforeach</td>
                    <td>{{ $r->received_at->format('d M Y, H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">No receipts yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
