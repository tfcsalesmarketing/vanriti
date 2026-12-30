@extends('admin.layouts.app')

@section('title', 'Before & After Showcase')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0 fw-bold">Before &amp; After Showcase</h4>
        <small class="text-muted">Manage Skin Care &amp; Hair Care transformation sliders and featured product links.</small>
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
    <div class="card-header fw-semibold bg-light">Add New Before &amp; After Item</div>
    <div class="card-body">
        <form action="{{ route('admin.before-after.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Category *</label>
                    <select name="category" class="form-select form-select-sm" required>
                        <option value="skin_care">Skin Care</option>
                        <option value="hair_care">Hair Care</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Title (Optional)</label>
                    <input type="text" name="title" class="form-control form-control-sm" placeholder="e.g. Visible Glow in 14 Days">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Sort Order</label>
                    <input type="number" name="sort_order" class="form-control form-control-sm" value="0" min="0">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-check form-switch mb-1">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="newIsActive" checked>
                        <label class="form-check-label small" for="newIsActive">Active</label>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Before Image (Dull Skin / Hair) *</label>
                    <input type="file" name="before_image" class="form-control form-control-sm" accept="image/*" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">After Image (Clean Skin / Hair) *</label>
                    <input type="file" name="after_image" class="form-control form-control-sm" accept="image/*" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Product Image *</label>
                    <input type="file" name="product_image" class="form-control form-control-sm" accept="image/*" required>
                </div>

                <div class="col-md-9">
                    <label class="form-label small fw-semibold">Product Link (Shop Now URL) *</label>
                    <input type="text" name="product_url" class="form-control form-control-sm" placeholder="https://vanriti.com/product/..." required>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">
                        <i class="bi bi-plus-lg"></i> Add Item
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold">Existing Items ({{ $items->total() }})</span>
        <form method="GET" action="{{ route('admin.before-after.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" style="width: 190px;" placeholder="Search title or link...">
            <select name="category" class="form-select form-select-sm" style="width: auto;">
                <option value="">All Categories</option>
                <option value="skin_care" @selected(request('category') === 'skin_care')>Skin Care</option>
                <option value="hair_care" @selected(request('category') === 'hair_care')>Hair Care</option>
            </select>
            <select name="status" class="form-select form-select-sm" style="width: auto;">
                <option value="">All Status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="hidden" @selected(request('status') === 'hidden')>Hidden</option>
            </select>
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
            @if(request()->hasAny(['search', 'category', 'status']))
                <a href="{{ route('admin.before-after.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            @endif
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Category</th>
                    <th>Before</th>
                    <th>After</th>
                    <th>Product</th>
                    <th>Title &amp; Link</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td>
                            <span class="badge {{ $item->category === 'skin_care' ? 'bg-success' : 'bg-dark' }}">
                                {{ $item->category === 'skin_care' ? 'Skin Care' : 'Hair Care' }}
                            </span>
                        </td>
                        <td><img src="{{ image_url($item->before_image) }}" alt="Before" class="rounded" style="width:56px;height:56px;object-fit:cover;"></td>
                        <td><img src="{{ image_url($item->after_image) }}" alt="After" class="rounded" style="width:56px;height:56px;object-fit:cover;"></td>
                        <td><img src="{{ image_url($item->product_image) }}" alt="Product" class="rounded" style="width:56px;height:56px;object-fit:cover;"></td>
                        <td>
                            <div class="fw-semibold">{{ $item->title ?: '—' }}</div>
                            <a href="{{ $item->product_url }}" target="_blank" class="text-muted text-truncate d-inline-block" style="max-width:240px;">{{ $item->product_url }}</a>
                        </td>
                        <td>
                            <span class="badge {{ $item->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $item->is_active ? 'Active' : 'Hidden' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editBaModal{{ $item->id }}">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('admin.before-after.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this item?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>

                            <div class="modal fade text-start" id="editBaModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-xl">
                                    <div class="modal-content">
                                        <form action="{{ route('admin.before-after.update', $item) }}" method="POST" enctype="multipart/form-data">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Edit Before &amp; After Item</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="row g-3">
                                                    <div class="col-md-4">
                                                        <label class="form-label small fw-semibold">Category *</label>
                                                        <select name="category" class="form-select form-select-sm" required>
                                                            <option value="skin_care" {{ $item->category === 'skin_care' ? 'selected' : '' }}>Skin Care</option>
                                                            <option value="hair_care" {{ $item->category === 'hair_care' ? 'selected' : '' }}>Hair Care</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label small fw-semibold">Title</label>
                                                        <input type="text" name="title" class="form-control form-control-sm" value="{{ $item->title }}">
                                                    </div>
                                                    <div class="col-md-2">
                                                        <label class="form-label small fw-semibold">Sort Order</label>
                                                        <input type="number" name="sort_order" class="form-control form-control-sm" value="{{ $item->sort_order }}" min="0">
                                                    </div>
                                                    <div class="col-md-2 d-flex align-items-end">
                                                        <div class="form-check form-switch mb-1">
                                                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editActive{{ $item->id }}" {{ $item->is_active ? 'checked' : '' }}>
                                                            <label class="form-check-label small" for="editActive{{ $item->id }}">Active</label>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label small fw-semibold">Replace Before Image</label>
                                                        <input type="file" name="before_image" class="form-control form-control-sm" accept="image/*">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label small fw-semibold">Replace After Image</label>
                                                        <input type="file" name="after_image" class="form-control form-control-sm" accept="image/*">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label small fw-semibold">Replace Product Image</label>
                                                        <input type="file" name="product_image" class="form-control form-control-sm" accept="image/*">
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label small fw-semibold">Product Link (URL) *</label>
                                                        <input type="text" name="product_url" class="form-control form-control-sm" value="{{ $item->product_url }}" required>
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
                    <tr><td colspan="7" class="text-center text-muted py-4">No Before &amp; After items added yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($items->hasPages())
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">Showing {{ $items->firstItem() }}–{{ $items->lastItem() }} of {{ $items->total() }}</small>
            {{ $items->links() }}
        </div>
    @endif
</div>
@endsection
