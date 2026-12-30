@extends('admin.layouts.app')

@section('title', '7-Order Streak Rewards')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-0 fw-bold">7-Order Streak Stamp Card</h4>
        <small class="text-muted">Deliver {{ $cfg['target'] }} qualifying orders (min ₹{{ number_format($cfg['min_order_value'], 0) }}) → unlock ₹{{ number_format($cfg['reward_amount'], 0) }} FREE single-use Fastrr coupon.</small>
    </div>
    <span class="badge {{ $cfg['enabled'] ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} px-3 py-2">
        {{ $cfg['enabled'] ? 'Program Active' : 'Program Paused' }}
    </span>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show small" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show small" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if($errors->any())
    <div class="alert alert-danger small"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-md"><div class="card p-3"><div class="text-muted small">Available Codes</div><div class="fs-4 fw-bold text-success">{{ $stats['available_codes'] }}</div></div></div>
    <div class="col-6 col-md"><div class="card p-3"><div class="text-muted small">Assigned Codes</div><div class="fs-4 fw-bold text-dark">{{ $stats['assigned_codes'] }}</div></div></div>
    <div class="col-6 col-md"><div class="card p-3"><div class="text-muted small">Active Streaks</div><div class="fs-4 fw-bold text-primary">{{ $stats['active_streaks'] }}</div></div></div>
    <div class="col-6 col-md"><div class="card p-3"><div class="text-muted small">Unlocked Rewards</div><div class="fs-4 fw-bold text-success">{{ $stats['unlocked_streaks'] }}</div></div></div>
    <div class="col-6 col-md"><div class="card p-3"><div class="text-muted small">Awaiting Code</div><div class="fs-4 fw-bold {{ $stats['awaiting_code'] > 0 ? 'text-danger' : 'text-muted' }}">{{ $stats['awaiting_code'] }}</div></div></div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'codes' ? 'active fw-semibold' : '' }}" href="{{ route('admin.order-streaks.index', ['tab' => 'codes']) }}">
            <i class="bi bi-ticket-perforated me-1"></i>Fastrr Code Pool ({{ $stats['available_codes'] }} left)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'streaks' ? 'active fw-semibold' : '' }}" href="{{ route('admin.order-streaks.index', ['tab' => 'streaks']) }}">
            <i class="bi bi-people me-1"></i>Customer Streaks
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'settings' ? 'active fw-semibold' : '' }}" href="{{ route('admin.order-streaks.index', ['tab' => 'settings']) }}">
            <i class="bi bi-sliders me-1"></i>Settings
        </a>
    </li>
</ul>

@if($tab === 'codes')
    <div class="card mb-4">
        <div class="card-header fw-semibold bg-light">Add Single-Use Fastrr Coupon Codes</div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.order-streaks.codes.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Coupon Codes (one per line or comma-separated) *</label>
                        <textarea name="codes_text" rows="4" class="form-control form-control-sm font-monospace" placeholder="STREAK499-A1B2&#10;STREAK499-C3D4&#10;STREAK499-E5F6" required></textarea>
                        <div class="form-text small">Create these in Fastrr as hidden single-use (max usage = 1) flat ₹{{ number_format($cfg['reward_amount'], 0) }} OFF codes.</div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Reward Amount (₹) *</label>
                        <input type="number" step="0.01" name="reward_amount" class="form-control form-control-sm" value="{{ $cfg['reward_amount'] }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Batch Note</label>
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="e.g. Jan Batch">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-sm btn-success fw-semibold px-4"><i class="bi bi-plus-lg me-1"></i>Add Codes to Pool</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold">Coupon Pool ({{ $codes->total() }})</span>
            <form method="GET" action="{{ route('admin.order-streaks.index') }}" class="d-flex flex-wrap gap-2">
                <input type="hidden" name="tab" value="codes">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="width:200px;" placeholder="Search code or customer...">
                <select name="status" class="form-select form-select-sm" style="width:auto;">
                    <option value="">All Status</option>
                    <option value="available" @selected(request('status') === 'available')>Available</option>
                    <option value="assigned" @selected(request('status') === 'assigned')>Assigned</option>
                </select>
                <button class="btn btn-sm btn-primary">Filter</button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('admin.order-streaks.index', ['tab' => 'codes']) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Value</th>
                        <th>Status</th>
                        <th>Assigned To</th>
                        <th>Assigned At</th>
                        <th>Note</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($codes as $c)
                        <tr>
                            <td><code class="fw-bold text-success">{{ $c->code }}</code></td>
                            <td>₹{{ number_format($c->reward_amount, 0) }}</td>
                            <td><span class="badge {{ $c->status === 'available' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ ucfirst($c->status) }}</span></td>
                            <td>{{ $c->assignedUser ? $c->assignedUser->name . ' (' . $c->assignedUser->email . ')' : '—' }}</td>
                            <td>{{ $c->assigned_at?->format('d M Y, h:i A') ?? '—' }}</td>
                            <td class="text-muted">{{ $c->notes ?: '—' }}</td>
                            <td class="text-end">
                                @if($c->status === 'available')
                                    <form method="POST" action="{{ route('admin.order-streaks.codes.destroy', $c) }}" onsubmit="return confirm('Delete unused code?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No Fastrr codes in pool yet. Add codes above!</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($codes->hasPages())
            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <small class="text-muted">Showing {{ $codes->firstItem() }}–{{ $codes->lastItem() }} of {{ $codes->total() }}</small>
                {{ $codes->links() }}
            </div>
        @endif
    </div>
@elseif($tab === 'streaks')
    <div class="card">
        <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-semibold">Customer Streaks ({{ $streaks->total() }})</span>
            <form method="GET" action="{{ route('admin.order-streaks.index') }}" class="d-flex flex-wrap gap-2">
                <input type="hidden" name="tab" value="streaks">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="width:200px;" placeholder="Search customer or code...">
                <select name="status" class="form-select form-select-sm" style="width:auto;">
                    <option value="">All Status</option>
                    <option value="in_progress" @selected(request('status') === 'in_progress')>In Progress</option>
                    <option value="reward_unlocked" @selected(request('status') === 'reward_unlocked')>Reward Unlocked</option>
                    <option value="awaiting_code" @selected(request('status') === 'awaiting_code')>Awaiting Code</option>
                </select>
                <button class="btn btn-sm btn-primary">Filter</button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('admin.order-streaks.index', ['tab' => 'streaks']) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Customer</th>
                        <th>Cycle</th>
                        <th>Progress</th>
                        <th>Reward Code</th>
                        <th>Status</th>
                        <th>Unlocked / Expiry</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($streaks as $s)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $s->user?->name ?? '—' }}</div>
                                <div class="text-muted">{{ $s->user?->email }} {{ $s->user?->phone ? '· '.$s->user->phone : '' }}</div>
                            </td>
                            <td>#{{ $s->cycle_number }}</td>
                            <td><span class="fw-bold">{{ $s->completed_count }} / {{ $s->target_count }}</span></td>
                            <td>@if($s->reward_code)<code class="text-success fw-bold">{{ $s->reward_code }}</code>@else—@endif</td>
                            <td>
                                <span class="badge {{ $s->status === 'reward_unlocked' ? 'bg-success-subtle text-success' : ($s->status === 'awaiting_code' ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary') }}">
                                    {{ ucwords(str_replace('_', ' ', $s->status)) }}
                                </span>
                            </td>
                            <td>
                                @if($s->unlocked_at)<div>Unlocked: {{ $s->unlocked_at->format('d M Y') }}</div>@endif
                                @if($s->expires_at)<div class="text-muted">Exp: {{ $s->expires_at->format('d M Y') }}</div>@endif
                            </td>
                            <td class="text-end">
                                @if($s->status === 'awaiting_code')
                                    <form method="POST" action="{{ route('admin.order-streaks.assign', $s) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-success">Assign Code</button>
                                    </form>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No customer streaks recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($streaks->hasPages())
            <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                <small class="text-muted">Showing {{ $streaks->firstItem() }}–{{ $streaks->lastItem() }} of {{ $streaks->total() }}</small>
                {{ $streaks->links() }}
            </div>
        @endif
    </div>
@else
    <div class="card" style="max-width:640px;">
        <div class="card-header fw-semibold bg-light">Streak Program Settings</div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.order-streaks.settings') }}">
                @csrf
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="streak_enabled" value="1" id="streakEnabledSw" @checked($cfg['enabled'])>
                    <label class="form-check-label fw-semibold" for="streakEnabledSw">Enable 7-Order Streak Stamp Card</label>
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Orders Required (Target) *</label>
                        <input type="number" name="streak_target" class="form-control form-control-sm" value="{{ $cfg['target'] }}" min="1" max="50" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Free Reward Cap (₹) *</label>
                        <input type="number" step="0.01" name="streak_reward_amount" class="form-control form-control-sm" value="{{ $cfg['reward_amount'] }}" min="1" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Min Order Value to Qualify (₹) *</label>
                        <input type="number" step="0.01" name="streak_min_order_value" class="form-control form-control-sm" value="{{ $cfg['min_order_value'] }}" min="0" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Coupon Validity (Days) *</label>
                        <input type="number" name="streak_expiry_days" class="form-control form-control-sm" value="{{ $cfg['expiry_days'] }}" min="1" max="365" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-sm btn-success fw-semibold px-4">Save Settings</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection
