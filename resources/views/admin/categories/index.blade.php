@extends('admin.layouts.app')

@section('title', 'Categories')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="mb-0 fw-bold">Categories</h5>
        <small class="text-muted">
            @if($isFiltered)
                {{ $categories->total() }} matching categories
            @else
                {{ $categories->total() }} root categories (with nested sub-categories)
            @endif
        </small>
    </div>
    <a href="{{ route('admin.categories.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Category</a>
</div>

<div class="card filter-card mb-3">
    <div class="card-body py-2.5">
        <form method="GET" action="{{ route('admin.categories.index') }}" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search category name or slug...">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="homepage" class="form-select form-select-sm">
                    <option value="">Homepage: All</option>
                    <option value="1" @selected(request('homepage') === '1')>Showcase Only</option>
                    <option value="0" @selected(request('homepage') === '0')>Not Showcase</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="parent_id" class="form-select form-select-sm">
                    <option value="">All Levels</option>
                    <option value="root" @selected(request('parent_id') === 'root')>Root Only</option>
                    @foreach($parentOptions as $opt)
                        <option value="{{ $opt->id }}" @selected((string) request('parent_id') === (string) $opt->id)>Under: {{ $opt->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Filter</button>
                @if($isFiltered)
                    <a href="{{ route('admin.categories.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Slug</th>
                    <th class="text-center">Products</th>
                    <th>Status</th>
                    <th class="text-center">Home Showcase</th>
                    <th class="text-center">Sort</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @if($isFiltered)
                    @forelse ($categories as $cat)
                        <tr>
                            <td class="fw-semibold">
                                {{ $cat->name }}
                                @if($cat->parent)
                                    <div class="small text-muted fw-normal">Parent: {{ $cat->parent->name }}</div>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $cat->slug }}</td>
                            <td class="text-center">{{ $cat->products_count }}</td>
                            <td>
                                <span class="badge {{ $cat->status === 'active' ? 'badge-soft-success' : 'badge-soft-secondary' }}">{{ ucfirst($cat->status) }}</span>
                            </td>
                            <td class="text-center">
                                @if ($cat->show_on_homepage)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check2"></i> Showcase</span>
                                @else
                                    <span class="text-muted small">&mdash;</span>
                                @endif
                            </td>
                            <td class="text-center">{{ $cat->sort_order }}</td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    <a href="{{ route('admin.categories.edit', $cat->slug) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $cat->slug) }}" data-confirm="Delete this category?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No matching categories found.</td>
                        </tr>
                    @endforelse
                @else
                    @forelse ($categories as $cat)
                        <tr>
                            <td class="fw-semibold">{{ $cat->name }}</td>
                            <td class="small text-muted">{{ $cat->slug }}</td>
                            <td class="text-center">{{ $cat->products_count }}</td>
                            <td>
                                <span class="badge {{ $cat->status === 'active' ? 'badge-soft-success' : 'badge-soft-secondary' }}">{{ ucfirst($cat->status) }}</span>
                            </td>
                            <td class="text-center">
                                @if ($cat->show_on_homepage)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check2"></i> Showcase</span>
                                @else
                                    <span class="text-muted small">&mdash;</span>
                                @endif
                            </td>
                            <td class="text-center">{{ $cat->sort_order }}</td>
                            <td class="text-end">
                                <div class="d-flex gap-1 justify-content-end">
                                    <a href="{{ route('admin.categories.edit', $cat->slug) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $cat->slug) }}" data-confirm="Delete this category?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @foreach ($cat->children as $child)
                            <tr>
                                <td class="fw-semibold" style="padding-left: 2.5rem;"><i class="bi bi-arrow-return-right me-1 text-muted"></i>{{ $child->name }}</td>
                                <td class="small text-muted">{{ $child->slug }}</td>
                                <td class="text-center">{{ $child->products_count }}</td>
                                <td>
                                    <span class="badge {{ $child->status === 'active' ? 'badge-soft-success' : 'badge-soft-secondary' }}">{{ ucfirst($child->status) }}</span>
                                </td>
                                <td class="text-center">
                                    @if ($child->show_on_homepage)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check2"></i> Showcase</span>
                                    @else
                                        <span class="text-muted small">&mdash;</span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $child->sort_order }}</td>
                                <td class="text-end">
                                    <div class="d-flex gap-1 justify-content-end">
                                        <a href="{{ route('admin.categories.edit', $child->slug) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <form method="POST" action="{{ route('admin.categories.destroy', $child->slug) }}" data-confirm="Delete this category?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @foreach ($child->children as $gc)
                                <tr>
                                    <td class="fw-semibold" style="padding-left: 4.5rem;"><i class="bi bi-arrow-return-right me-1 text-muted"></i><i class="bi bi-arrow-return-right me-1 text-muted"></i>{{ $gc->name }}</td>
                                    <td class="small text-muted">{{ $gc->slug }}</td>
                                    <td class="text-center">{{ $gc->products_count }}</td>
                                    <td>
                                        <span class="badge {{ $gc->status === 'active' ? 'badge-soft-success' : 'badge-soft-secondary' }}">{{ ucfirst($gc->status) }}</span>
                                    </td>
                                    <td class="text-center">
                                        @if ($gc->show_on_homepage)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check2"></i> Showcase</span>
                                        @else
                                            <span class="text-muted small">&mdash;</span>
                                        @endif
                                    </td>
                                    <td class="text-center">{{ $gc->sort_order }}</td>
                                    <td class="text-end">
                                        <div class="d-flex gap-1 justify-content-end">
                                            <a href="{{ route('admin.categories.edit', $gc->slug) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                            <form method="POST" action="{{ route('admin.categories.destroy', $gc->slug) }}" data-confirm="Delete this category?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No categories found.</td>
                        </tr>
                    @endforelse
                @endif
            </tbody>
        </table>
    </div>
    @if($categories->hasPages())
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <small class="text-muted">Showing {{ $categories->firstItem() }}–{{ $categories->lastItem() }} of {{ $categories->total() }}</small>
            {{ $categories->links() }}
        </div>
    @endif
</div>
@endsection
