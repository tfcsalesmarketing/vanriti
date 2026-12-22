@extends('admin.layouts.app')

@section('title', 'Marketing Contacts')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-0 fw-bold">Marketing Contacts</h4>
        <small class="text-muted">External leads &amp; non-registered contacts for WhatsApp Broadcast Campaigns.</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.whatsapp.marketing-contacts.sample') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-file-earmark-arrow-down me-1"></i> Sample CSV
        </a>
        <a href="{{ route('admin.whatsapp.marketing-contacts.export') }}" class="btn btn-sm btn-outline-success">
            <i class="bi bi-download me-1"></i> Export All
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header fw-semibold bg-light">Add Contact Manually</div>
            <div class="card-body">
                <form action="{{ route('admin.whatsapp.marketing-contacts.store') }}" method="POST">
                    @csrf
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Name</label>
                            <input type="text" name="name" class="form-control form-control-sm" placeholder="Full Name">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Phone *</label>
                            <input type="text" name="phone" class="form-control form-control-sm" placeholder="919876543210" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Tags</label>
                            <input type="text" name="tags" class="form-control form-control-sm" placeholder="lead,fb">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-success w-100 fw-semibold">Add</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header fw-semibold bg-light">Bulk Import (CSV)</div>
            <div class="card-body">
                <form action="{{ route('admin.whatsapp.marketing-contacts.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="input-group input-group-sm">
                        <input type="file" name="file" class="form-control" accept=".csv,.txt" required>
                        <button type="submit" class="btn btn-primary fw-semibold">
                            <i class="bi bi-upload me-1"></i> Import
                        </button>
                    </div>
                    <small class="text-muted d-block mt-1">Columns: <code>name, phone, email, tags</code> (download Sample CSV above).</small>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-light d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Contacts ({{ $contacts->total() }})</span>
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Search name, phone, tags...">
            <button class="btn btn-sm btn-outline-secondary">Search</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Tags</th>
                    <th>Source</th>
                    <th>Subscribed</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($contacts as $c)
                    <tr>
                        <td class="fw-semibold">{{ $c->name ?: '—' }}</td>
                        <td>{{ $c->phone }}</td>
                        <td>{{ $c->email ?: '—' }}</td>
                        <td>{{ $c->tags ?: '—' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $c->source }}</span></td>
                        <td>
                            <span class="badge {{ $c->is_subscribed ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $c->is_subscribed ? 'Yes' : 'No' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editMcModal{{ $c->id }}">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('admin.whatsapp.marketing-contacts.destroy', $c) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete contact?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>

                            <div class="modal fade text-start" id="editMcModal{{ $c->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form action="{{ route('admin.whatsapp.marketing-contacts.update', $c) }}" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Edit Marketing Contact</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-2">
                                                    <label class="form-label small fw-semibold">Name</label>
                                                    <input type="text" name="name" class="form-control form-control-sm" value="{{ $c->name }}">
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label small fw-semibold">Phone *</label>
                                                    <input type="text" name="phone" class="form-control form-control-sm" value="{{ $c->phone }}" required>
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label small fw-semibold">Email</label>
                                                    <input type="email" name="email" class="form-control form-control-sm" value="{{ $c->email }}">
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label small fw-semibold">Tags</label>
                                                    <input type="text" name="tags" class="form-control form-control-sm" value="{{ $c->tags }}">
                                                </div>
                                                <div class="form-check form-switch mt-2">
                                                    <input class="form-check-input" type="checkbox" name="is_subscribed" value="1" id="mcSub{{ $c->id }}" {{ $c->is_subscribed ? 'checked' : '' }}>
                                                    <label class="form-check-label small" for="mcSub{{ $c->id }}">Subscribed</label>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-sm btn-success fw-semibold">Save</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No marketing contacts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $contacts->links() }}</div>
</div>
@endsection
