@extends('admin.layouts.app')

@section('title', 'Banners')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="mb-0 fw-bold">Banners</h5>
        <small class="text-muted">{{ $banners->total() }} banners total</small>
    </div>
    <a href="{{ route('admin.banners.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Banner</a>
</div>

<div class="card filter-card mb-3">
    <div class="card-body py-2.5">
        <form method="GET" action="{{ route('admin.banners.index') }}" class="row g-2 align-items-center">
            <div class="col-md-3">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search title, link, position...">
            </div>
            <div class="col-md-2">
                <select name="type" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    <option value="hero" @selected(request('type') === 'hero')>Hero</option>
                    <option value="promotional" @selected(request('type') === 'promotional')>Promotional</option>
                    <option value="section" @selected(request('type') === 'section')>Section</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="position" class="form-select form-select-sm">
                    <option value="">All Positions</option>
                    @foreach(\App\Models\Banner::HERO_POSITIONS + \App\Models\Banner::SECTION_POSITIONS as $pk => $pl)
                        <option value="{{ $pk }}" @selected(request('position') === $pk)>{{ $pl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Filter</button>
                @if(request()->hasAny(['search', 'type', 'position', 'status']))
                    <a href="{{ route('admin.banners.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                    <th>Desktop</th>
                    <th>Mobile</th>
                    <th>Link</th>
                    <th>Position</th>
                    <th>Type</th>
                    <th>Sort</th>
                    <th>Status</th>
                    <th>Dates</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($banners as $banner)
                    <tr>
                        <td>
                            @if ($banner->image)
                                <img src="{{ image_url($banner->image) }}" alt="" class="img-thumb">
                            @else
                                <div class="rounded bg-light d-flex align-items-center justify-content-center" style="width:48px;height:48px;">
                                    <i class="bi bi-image text-muted"></i>
                                </div>
                            @endif
                        </td>
                        <td>
                            @if ($banner->mobile_image)
                                <img src="{{ image_url($banner->mobile_image) }}" alt="" class="img-thumb">
                            @else
                                <span class="badge badge-soft-secondary" title="No mobile image set. The desktop image is shown on phones.">
                                    <i class="bi bi-arrow-repeat me-1"></i>Uses desktop
                                </span>
                            @endif
                        </td>
                        <td class="small">
                            @if ($banner->link)
                                <a href="{{ $banner->link }}" target="_blank" class="text-truncate d-inline-block" style="max-width:200px;">{{ $banner->link }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td class="small">
                            {{ \App\Models\Banner::SECTION_POSITIONS[$banner->position]
                                ?? \App\Models\Banner::HERO_POSITIONS[$banner->position]
                                ?? $banner->position }}
                        </td>
                        <td>
                            <span class="badge badge-soft-primary">{{ ucfirst($banner->type) }}</span>
                        </td>
                        <td class="small">{{ $banner->sort_order }}</td>
                        <td>
                            <span class="badge {{ $banner->status === 'active' ? 'badge-soft-success' : 'badge-soft-secondary' }}">{{ ucfirst($banner->status) }}</span>
                        </td>
                        <td class="small text-muted">
                            @if ($banner->starts_at || $banner->expires_at)
                                <div>{{ $banner->starts_at?->format('d M Y') ?: '—' }}</div>
                                <div>{{ $banner->expires_at?->format('d M Y') ?: '—' }}</div>
                            @else
                                —
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-flex gap-1 justify-content-end">
                                <a href="{{ route('admin.banners.edit', $banner) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="{{ route('admin.banners.destroy', $banner) }}" data-confirm="Delete this banner?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No banners found.</td>
                        </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">
        {{ $banners->links() }}
    </div>
</div>
@endsection