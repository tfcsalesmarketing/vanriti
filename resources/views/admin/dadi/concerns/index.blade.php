@extends('admin.layouts.app')

@section('title', 'Dadi Suitable Concerns')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0 fw-bold">Dadi Suitable Concerns</h4>
        <small class="text-muted">Manage skin &amp; hair concerns for Dadi AI product profiles.</small>
    </div>
    <a href="{{ route('admin.dadi.product-profiles.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back to Product Profiles
    </a>
</div>

<div class="card mb-4">
    <div class="card-header fw-semibold bg-light">Add Concern</div>
    <div class="card-body">
        <form action="{{ route('admin.dadi.concerns.store') }}" method="POST">
            @csrf
            <div class="row g-2 align-items-end">
                <div class="col-md-7">
                    <label class="form-label small fw-semibold">Concern Name *</label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Hair Fall, Dandruff, Acne, Dry Skin" required>
                </div>
                <div class="col-md-2">
                    <div class="form-check form-switch mb-1">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="dcActiveNew" checked>
                        <label class="form-check-label small" for="dcActiveNew">Active</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sm btn-success w-100 fw-semibold">Add Concern</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold">All Concerns ({{ $concerns->total() }})</span>
        <form method="GET" action="{{ route('admin.dadi.concerns.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="width: 190px;" placeholder="Search name or slug...">
            <select name="status" class="form-select form-select-sm" style="width: auto;">
                <option value="">All Status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="hidden" @selected(request('status') === 'hidden')>Hidden</option>
            </select>
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
            @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('admin.dadi.concerns.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            @endif
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($concerns as $c)
                    <tr>
                        <td class="fw-semibold">{{ $c->name }}</td>
                        <td class="text-muted">{{ $c->slug }}</td>
                        <td><span class="badge {{ $c->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $c->is_active ? 'Active' : 'Hidden' }}</span></td>
                        <td class="text-end">
                            <form action="{{ route('admin.dadi.concerns.destroy', $c) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete concern?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No concerns added yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($concerns->hasPages())
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">Showing {{ $concerns->firstItem() }}–{{ $concerns->lastItem() }} of {{ $concerns->total() }}</small>
            {{ $concerns->links() }}
        </div>
    @endif
</div>
@endsection
