@extends('admin.layouts.app')

@section('title', 'Problems')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0 fw-bold">Problems</h4>
        <small class="text-muted">Manage hair, skin, and wellness problems and assign them to products.</small>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show small" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger small">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="card mb-4">
    <div class="card-header fw-semibold bg-light">Add New Problem</div>
    <div class="card-body">
        <form action="{{ route('admin.problems.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Problem Name *</label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="e.g. Hair Fall, Dandruff" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Subtitle / Group</label>
                    <input type="text" name="subtitle" class="form-control form-control-sm" placeholder="e.g. Hair Care, Skin Care">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Image</label>
                    <input type="file" name="image" class="form-control form-control-sm" accept="image/*">
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-semibold">Order</label>
                    <input type="number" name="sort_order" class="form-control form-control-sm" value="0" min="0">
                </div>
                <div class="col-md-1">
                    <div class="form-check form-switch mb-1">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="probActiveNew" checked>
                        <label class="form-check-label small" for="probActiveNew">Active</label>
                    </div>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">
                        <i class="bi bi-plus-lg"></i> Add
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold">All Problems ({{ $problems->total() }})</span>
        <form method="GET" action="{{ route('admin.problems.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="width: 190px;" placeholder="Search name, subtitle, slug...">
            <select name="status" class="form-select form-select-sm" style="width: auto;">
                <option value="">All Status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="hidden" @selected(request('status') === 'hidden')>Hidden</option>
            </select>
            <select name="allocated" class="form-select form-select-sm" style="width: auto;">
                <option value="">All Allocation</option>
                <option value="yes" @selected(request('allocated') === 'yes')>Has Products</option>
                <option value="no" @selected(request('allocated') === 'no')>Unused</option>
            </select>
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
            @if(request()->hasAny(['search', 'status', 'allocated']))
                <a href="{{ route('admin.problems.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            @endif
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Products</th>
                    <th>Order</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($problems as $prob)
                    <tr>
                        <td>
                            @if($prob->image)
                                <img src="{{ image_url($prob->image) }}" alt="{{ $prob->name }}" class="rounded-circle" style="width:44px;height:44px;object-fit:cover;">
                            @else
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-light border text-muted" style="width:44px;height:44px;">
                                    <i class="bi bi-heart-pulse"></i>
                                </span>
                            @endif
                        </td>
                        <td class="fw-semibold">
                            {{ $prob->name }}
                            @if($prob->subtitle)
                                <div class="text-muted fw-normal" style="font-size: 11px;">{{ $prob->subtitle }}</div>
                            @endif
                        </td>
                        <td class="text-muted">{{ $prob->slug }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $prob->products_count }}</span></td>
                        <td>{{ $prob->sort_order }}</td>
                        <td>
                            <span class="badge {{ $prob->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $prob->is_active ? 'Active' : 'Hidden' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editProbModal{{ $prob->id }}">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('admin.problems.destroy', $prob) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this problem?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>

                            <div class="modal fade text-start" id="editProbModal{{ $prob->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form action="{{ route('admin.problems.update', $prob) }}" method="POST" enctype="multipart/form-data">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Edit Problem</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold">Name *</label>
                                                    <input type="text" name="name" class="form-control form-control-sm" value="{{ $prob->name }}" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold">Subtitle / Group</label>
                                                    <input type="text" name="subtitle" class="form-control form-control-sm" value="{{ $prob->subtitle }}">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label small fw-semibold">Replace Image</label>
                                                    <input type="file" name="image" class="form-control form-control-sm" accept="image/*">
                                                </div>
                                                <div class="row g-2">
                                                    <div class="col-6">
                                                        <label class="form-label small fw-semibold">Sort Order</label>
                                                        <input type="number" name="sort_order" class="form-control form-control-sm" value="{{ $prob->sort_order }}" min="0">
                                                    </div>
                                                    <div class="col-6 d-flex align-items-end">
                                                        <div class="form-check form-switch mb-1">
                                                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="probActive{{ $prob->id }}" {{ $prob->is_active ? 'checked' : '' }}>
                                                            <label class="form-check-label small" for="probActive{{ $prob->id }}">Active</label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-sm btn-success fw-semibold">Save Changes</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No problems added yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($problems->hasPages())
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">Showing {{ $problems->firstItem() }}–{{ $problems->lastItem() }} of {{ $problems->total() }}</small>
            {{ $problems->links() }}
        </div>
    @endif
</div>
@endsection
