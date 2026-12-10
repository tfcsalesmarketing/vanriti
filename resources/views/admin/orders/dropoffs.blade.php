@extends('admin.layouts.app')

@section('title', 'Checkout Drop-offs & Reasons')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="mb-0 fw-bold">Fast Checkout Drop-offs &amp; Exit Reasons</h5>
        <div class="text-muted small mt-0.5">
            Track abandoned sessions and exit feedback captured from Shiprocket Fastrr webhooks.
        </div>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('admin.settings.index', ['tab' => 'fast_checkout']) }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-broadcast me-1"></i>Webhook Setup
        </a>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-dark">
            <i class="bi bi-receipt me-1"></i>All Orders
        </a>
    </div>
</div>

{{-- KPI Summary Cards --}}
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card border shadow-xs h-100">
            <div class="card-body py-2.5 px-3">
                <div class="text-muted small">Total Drop-offs</div>
                <div class="fs-5 fw-bold text-dark">{{ number_format($totalDropoffs) }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border shadow-xs h-100">
            <div class="card-body py-2.5 px-3">
                <div class="text-muted small">Unrecovered Value</div>
                <div class="fs-5 fw-bold text-danger">{{ format_price($unrecoveredValue) }}</div>
                <div class="text-muted" style="font-size:0.72rem;">{{ number_format($unrecoveredCount) }} pending</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border shadow-xs h-100">
            <div class="card-body py-2.5 px-3">
                <div class="text-muted small">Recovered Orders</div>
                <div class="fs-5 fw-bold text-success">{{ number_format($recoveredCount) }}</div>
                <div class="text-muted" style="font-size:0.72rem;">
                    {{ $totalDropoffs > 0 ? round(($recoveredCount / $totalDropoffs) * 100, 1) : 0 }}% recovery rate
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border shadow-xs h-100">
            <div class="card-body py-2.5 px-3">
                <div class="text-muted small">Top Drop-off Reason</div>
                @php $topReason = $reasonBreakdown->first(); @endphp
                <div class="fw-bold text-dark text-truncate" title="{{ $topReason?->reason_label ?? '—' }}">
                    {{ $topReason?->reason_label ?? 'No data yet' }}
                </div>
                <div class="text-muted" style="font-size:0.72rem;">
                    {{ $topReason ? $topReason->total.' time(s)' : 'Configure Abandon Cart webhook' }}
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Reason Breakdown Filter Pills --}}
@if ($reasonBreakdown->isNotEmpty())
<div class="card border shadow-xs mb-3">
    <div class="card-body py-2 px-3">
        <div class="small fw-semibold text-muted mb-2"><i class="bi bi-pie-chart me-1"></i>Drop-off Reason Breakdown (Click to filter)</div>
        <div class="d-flex flex-wrap gap-1.5">
            <a href="{{ route('admin.orders.dropoffs.index', request()->except('reason', 'page')) }}"
               class="btn btn-xs {{ $reasonFilter === '' ? 'btn-dark' : 'btn-outline-secondary' }}">
                All ({{ $totalDropoffs }})
            </a>
            @foreach ($reasonBreakdown as $rb)
                <a href="{{ route('admin.orders.dropoffs.index', array_merge(request()->except('page'), ['reason' => $rb->reason_label])) }}"
                   class="btn btn-xs {{ $reasonFilter === $rb->reason_label ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary' }}">
                    {{ Str::limit($rb->reason_label, 42) }}
                    <span class="badge bg-light text-dark border ms-1">{{ $rb->total }}</span>
                </a>
            @endforeach
        </div>
    </div>
</div>
@endif

{{-- Filter Bar --}}
<div class="card filter-card mb-3 shadow-xs border">
    <div class="card-body p-2.5">
        <form method="GET" action="{{ route('admin.orders.dropoffs.index') }}" class="row g-2 align-items-center">
            @if ($reasonFilter !== '')
                <input type="hidden" name="reason" value="{{ $reasonFilter }}">
            @endif
            <div class="col-12 col-md-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control border-start-0"
                           placeholder="Phone, name, email, reason, cart ID..." value="{{ $search }}">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <select name="status" class="form-select form-select-sm js-auto-submit">
                    <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>All Drop-offs</option>
                    <option value="unrecovered" {{ $statusFilter === 'unrecovered' ? 'selected' : '' }}>Unrecovered</option>
                    <option value="recovered" {{ $statusFilter === 'recovered' ? 'selected' : '' }}>Recovered</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}" title="From Date">
            </div>
            <div class="col-6 col-md-2">
                <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}" title="To Date">
            </div>
            <div class="col-auto d-flex gap-1 ms-auto">
                <button type="submit" class="btn btn-sm btn-dark"><i class="bi bi-funnel"></i> Filter</button>
                <a href="{{ route('admin.orders.dropoffs.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- Table --}}
<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Dropped At</th>
                    <th>Customer</th>
                    <th>Cart Summary</th>
                    <th class="text-end">Cart Total</th>
                    <th>Drop-off Reason &amp; Stage</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dropoffs as $dropoff)
                    <tr>
                        <td class="small text-muted" style="white-space: nowrap;">
                            {{ ($dropoff->dropped_at ?? $dropoff->created_at)?->format('d M Y') }}
                            <div style="font-size:0.72rem; color:#8C9E90;">{{ ($dropoff->dropped_at ?? $dropoff->created_at)?->format('h:i A') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold small text-dark">{{ $dropoff->customer_name ?: ($dropoff->user?->name ?: 'Guest') }}</div>
                            @if ($dropoff->customer_phone)
                                <div class="small text-muted font-monospace">{{ $dropoff->customer_phone }}</div>
                            @endif
                            @if ($dropoff->customer_email)
                                <div class="small text-muted" style="font-size:0.72rem;">{{ $dropoff->customer_email }}</div>
                            @endif
                        </td>
                        <td class="small">
                            @php $items = is_array($dropoff->items) ? $dropoff->items : []; @endphp
                            @if ($items !== [])
                                @foreach (array_slice($items, 0, 2) as $it)
                                    <div class="text-dark">{{ $it['name'] ?? 'Product' }} &times; {{ $it['quantity'] ?? 1 }}</div>
                                @endforeach
                                @if (count($items) > 2)
                                    <div class="text-muted" style="font-size:0.72rem;">+{{ count($items) - 2 }} more item(s)</div>
                                @endif
                            @else
                                <span class="text-muted">{{ $dropoff->items_count }} item(s)</span>
                            @endif
                            @if ($dropoff->fastrr_cart_id || $dropoff->fastrr_order_id)
                                <div class="text-muted font-monospace mt-0.5" style="font-size:0.7rem;">
                                    Ref: {{ $dropoff->fastrr_cart_id ?: $dropoff->fastrr_order_id }}
                                </div>
                            @endif
                        </td>
                        <td class="text-end fw-bold small">{{ format_price((float) $dropoff->cart_total) }}</td>
                        <td>
                            @if ($dropoff->dropoff_reason)
                                <span class="badge bg-warning-subtle text-dark border border-warning-subtle text-wrap text-start" style="max-width:240px;">
                                    {{ $dropoff->dropoff_reason }}
                                </span>
                            @else
                                <span class="text-muted small">Not specified</span>
                            @endif
                            <div class="text-muted mt-1" style="font-size:0.72rem;">
                                @if ($dropoff->checkout_stage)
                                    Stage: <span class="fw-semibold">{{ ucwords(str_replace('_', ' ', $dropoff->checkout_stage)) }}</span> &bull;
                                @endif
                                <span>{{ $dropoff->status }}</span>
                            </div>
                        </td>
                        <td>
                            @if ($dropoff->is_recovered && $dropoff->order)
                                <a href="{{ route('admin.orders.show', $dropoff->order) }}" class="badge bg-success-subtle text-success border border-success-subtle text-decoration-none">
                                    <i class="bi bi-check-circle me-1"></i>Recovered ({{ $dropoff->order->order_number }})
                                </a>
                            @elseif ($dropoff->whatsapp_recovery_sent_at)
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">WA Sent</span>
                                <div class="text-muted" style="font-size:0.68rem;">{{ $dropoff->whatsapp_recovery_sent_at->diffForHumans() }}</div>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border">Unrecovered</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-flex gap-1 justify-content-end">
                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary p-1 px-2 js-view-dropoff-json"
                                        title="View Raw Fastrr Payload"
                                        data-payload="{{ json_encode($dropoff->raw_payload ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}">
                                    <i class="bi bi-code-slash"></i>
                                </button>
                                @if (auth('admin')->user()?->hasPermission('manage-orders'))
                                    @if ($dropoff->customer_phone && ! $dropoff->is_recovered)
                                        <form method="POST" action="{{ route('admin.orders.dropoffs.recover', $dropoff) }}" class="d-inline"
                                              data-confirm="Send WhatsApp checkout recovery message to {{ $dropoff->customer_phone }}?">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success p-1 px-2" title="Send WhatsApp Recovery">
                                                <i class="bi bi-whatsapp"></i>
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.orders.dropoffs.destroy', $dropoff) }}" class="d-inline"
                                          data-confirm="Delete this drop-off record?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger p-1 px-2" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                            No Fastrr checkout drop-offs recorded yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($dropoffs->hasPages())
        <div class="card-footer bg-white py-2">
            {{ $dropoffs->links() }}
        </div>
    @endif
</div>

{{-- Raw Payload Modal --}}
<div class="modal fade" id="dropoffPayloadModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Raw Fastrr Drop-off Webhook Payload</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body bg-light">
                <pre class="mb-0 small font-monospace" id="dropoffPayloadPre" style="white-space: pre-wrap; word-break: break-word;"></pre>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
(function () {
    document.querySelectorAll('.js-auto-submit').forEach(function (el) {
        el.addEventListener('change', function () {
            if (el.form) el.form.submit();
        });
    });

    var modalEl = document.getElementById('dropoffPayloadModal');
    var preEl = document.getElementById('dropoffPayloadPre');
    document.querySelectorAll('.js-view-dropoff-json').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (preEl) preEl.textContent = btn.getAttribute('data-payload') || '{}';
            if (modalEl && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        });
    });
})();
</script>
@endpush
