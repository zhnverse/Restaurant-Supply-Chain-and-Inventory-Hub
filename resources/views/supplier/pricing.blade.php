@extends('layouts.app')

@section('title', 'Supplier Pricing')

@section('breadcrumb')
    <li class="breadcrumb-item active">Supplier Pricing</li>
@endsection

@section('content')
<div class="page-header">
    <h1><i class="fa-solid fa-tags me-2 text-primary"></i>Supplier Volume Pricing</h1>
    <p>Quantity price tiers per supplier and ingredient. A purchase order uses the tier for its quantity, and keeps that price after approval.</p>
</div>

<div class="card mb-4">
    <div class="card-header">Set price tiers</div>
    <div class="card-body">
        <form method="POST" action="{{ route('supplier-pricing.store') }}">
            @csrf
            <div class="row g-2 mb-3">
                <div class="col-md-4"><input class="form-control" name="supplier" placeholder="Supplier" value="{{ old('supplier') }}" required></div>
                <div class="col-md-4">
                    <select class="form-select" name="ingredient_id">
                        @foreach($ingredients as $i)<option value="{{ $i->id }}" @selected(old('ingredient_id') == $i->id)>{{ $i->name }} ({{ $i->unit }})</option>@endforeach
                    </select>
                </div>
            </div>
            @for($t = 0; $t < 3; $t++)
                <div class="row g-2 mb-2">
                    <div class="col-md-4"><input class="form-control" type="number" step="0.01" min="0.01" name="tiers[{{ $t }}][minimum_quantity]" placeholder="Tier {{ $t + 1 }}: from quantity" value="{{ old("tiers.$t.minimum_quantity") }}" @required($t === 0)></div>
                    <div class="col-md-4"><input class="form-control" type="number" step="0.01" min="0" name="tiers[{{ $t }}][unit_price]" placeholder="Unit price (BDT)" value="{{ old("tiers.$t.unit_price") }}" @required($t === 0)></div>
                </div>
            @endfor
            <button class="btn btn-primary mt-2">Save tiers</button>
            <span class="small text-muted ms-2">Saving replaces this supplier's existing tiers for the ingredient.</span>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table mb-0">
            <thead><tr><th>Supplier</th><th>Ingredient</th><th>Price tiers</th></tr></thead>
            <tbody>
            @forelse($products as $p)
                <tr>
                    <td>{{ $p->supplier }}</td>
                    <td>{{ $p->ingredient->name }}</td>
                    <td class="small">@foreach($p->tiers as $tier){{ rtrim(rtrim($tier->minimum_quantity, '0'), '.') }}+ {{ $p->ingredient->unit }} @ ৳{{ number_format($tier->unit_price, 2) }}<br>@endforeach</td>
                </tr>
            @empty
                <tr><td colspan="3" class="text-center text-muted py-4">No supplier offerings yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
