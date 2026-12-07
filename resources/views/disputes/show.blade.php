@extends('layouts.app')

@section('title', 'Dispute #' . $dispute->id)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('disputes.index') }}" class="text-muted text-decoration-none">Invoice Disputes</a></li>
    <li class="breadcrumb-item active">#{{ $dispute->id }}</li>
@endsection

@section('content')
<div class="page-header">
    <h1>Dispute #{{ $dispute->id }}: {{ $dispute->subject }}
        <span class="badge bg-{{ $dispute->isOpen() ? 'warning text-dark' : 'success' }} fs-6 align-middle">{{ ucfirst($dispute->status) }}</span></h1>
    <p>Invoice {{ $dispute->invoice_number }} · {{ $dispute->supplier }}
        @if($dispute->invoice) · ৳{{ number_format($dispute->invoice->total_amount, 2) }} · match: {{ str_replace('_', ' ', $dispute->invoice->match_status) }} @endif
        · opened by {{ $dispute->opener->name ?? '—' }} on {{ $dispute->created_at->format('d M Y') }}</p>
</div>

<div class="card mb-4">
    <div class="card-body">
        <p class="mb-0">{{ $dispute->description }}</p>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Messages</div>
    <div class="card-body">
        @forelse($dispute->messages as $m)
            <div class="bg-light rounded p-2 mb-2">
                <div class="small text-muted">{{ $m->user->name ?? $m->sender }} · {{ $m->created_at->format('d M Y, H:i') }}</div>
                <div>{{ $m->message }}</div>
                @if($m->attachment_path)<a class="small" href="{{ asset('storage/' . $m->attachment_path) }}" target="_blank"><i class="fa-solid fa-paperclip me-1"></i>Evidence</a>@endif
            </div>
        @empty
            <p class="text-muted small">No messages yet.</p>
        @endforelse

        @if($dispute->isOpen())
            <form method="POST" enctype="multipart/form-data" action="{{ route('disputes.messages', $dispute) }}" class="mt-3">
                @csrf
                <textarea class="form-control mb-2" name="message" rows="2" placeholder="Write a message" required></textarea>
                <div class="d-flex gap-2">
                    <input class="form-control" type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf">
                    <button class="btn btn-primary">Send</button>
                </div>
            </form>
        @endif
    </div>
</div>

@if($dispute->isOpen() && auth()->user()?->isManager())
    <div class="card">
        <div class="card-header">Resolve</div>
        <div class="card-body">
            <form method="POST" action="{{ route('disputes.resolve', $dispute) }}">
                @csrf
                <textarea class="form-control mb-2" name="resolution" rows="2" placeholder="Outcome (e.g. supplier issued credit note CN-12)" required></textarea>
                @if($dispute->invoice?->match_status === 'discrepancy')
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="accept_invoice" value="1" id="accept">
                        <label class="form-check-label" for="accept">Accept the invoice as billed so it can be posted and paid</label>
                    </div>
                @endif
                <button class="btn btn-success">Mark resolved</button>
            </form>
        </div>
    </div>
@elseif(!$dispute->isOpen())
    <div class="alert alert-success">Resolved by {{ $dispute->resolver->name ?? 'manager' }} on {{ $dispute->resolved_at?->format('d M Y') }}: {{ $dispute->resolution }}</div>
@endif
@endsection
