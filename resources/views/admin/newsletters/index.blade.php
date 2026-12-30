@extends('admin.layouts.app')

@section('title', 'Newsletter')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="mb-0 fw-bold">Newsletter Subscribers</h5>
        <small class="text-muted">{{ $newsletters->total() }} subscribers total</small>
    </div>
</div>

<div class="card filter-card mb-3">
    <div class="card-body py-2.5">
        <form method="GET" action="{{ route('admin.newsletters.index') }}" class="row g-2 align-items-center">
            <div class="col-md-5">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search email or name...">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="subscribed" @selected(request('status') === 'subscribed')>Subscribed</option>
                    <option value="unsubscribed" @selected(request('status') === 'unsubscribed')>Unsubscribed</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('admin.newsletters.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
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
                    <th>Email</th>
                    <th>Name</th>
                    <th>Status</th>
                    <th>Subscribed At</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($newsletters as $newsletter)
                    <tr>
                        <td class="small fw-semibold">{{ $newsletter->email }}</td>
                        <td class="small">{{ $newsletter->name ?: '—' }}</td>
                        <td>
                            <span class="badge {{ $newsletter->is_subscribed ? 'bg-success' : 'bg-secondary' }}">{{ $newsletter->is_subscribed ? 'Subscribed' : 'Unsubscribed' }}</span>
                        </td>
                        <td class="small text-muted">{{ $newsletter->subscribed_at?->format('d M Y H:i') ?: '—' }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('admin.newsletters.destroy', $newsletter->id) }}" data-confirm="Delete this subscription?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted">No newsletter subscribers found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">
        {{ $newsletters->links() }}
    </div>
</div>
@endsection
