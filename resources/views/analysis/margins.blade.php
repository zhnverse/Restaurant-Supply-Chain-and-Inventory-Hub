@extends('layouts.app')

@section('title', 'Recipe Margins')

@section('breadcrumb')
    <li class="breadcrumb-item active">Recipe Margins</li>
@endsection

@section('content')
<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h1><i class="fa-solid fa-chart-line me-2 text-success"></i>Recipe Cost &amp; Margin Analysis</h1>
        <p>Ingredient cost per dish from current cost per unit, compared with the selling price.</p>
    </div>
    @if(auth()->user()?->isManager())
        <form method="POST" action="{{ route('margins.target') }}" class="d-flex gap-2 align-items-center">@csrf
            <label class="small text-nowrap">Margin target %</label>
            <input type="number" name="margin_target_percent" step="0.1" min="0" max="100" class="form-control" style="width:100px" value="{{ $target }}" required>
            <button class="btn btn-outline-primary">Save</button>
        </form>
    @endif
</div>

<div class="alert alert-{{ $belowCount ? 'warning' : 'success' }}">
    {{ $belowCount }} dish(es) below the {{ $target }}% margin target.
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table mb-0">
            <thead><tr><th>Dish</th><th class="text-end">Selling price</th><th class="text-end">Ingredient cost</th><th class="text-end">Gross margin</th><th class="text-end">Margin %</th><th></th></tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr @class(['table-warning' => $row['below_target']])>
                    <td class="fw-semibold">{{ $row['dish']->name }}</td>
                    <td class="text-end">৳{{ number_format($row['dish']->price, 2) }}</td>
                    <td class="text-end">৳{{ number_format($row['cost'], 2) }}</td>
                    <td class="text-end">৳{{ number_format($row['margin'], 2) }}</td>
                    <td class="text-end">{{ number_format($row['margin_pct'], 1) }}%</td>
                    <td>@if($row['below_target'])<span class="badge bg-warning text-dark">Below target</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">No dishes yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
