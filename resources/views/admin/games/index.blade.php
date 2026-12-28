@extends('admin.layouts.app')

@section('title', 'Games & Rewards')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0 fw-bold">Games &amp; Rewards</h4>
        <small class="text-muted">Manage each game's settings, visuals, and rewards in its own dedicated tab.</small>
    </div>
    <div class="d-flex gap-2">
        @if($activeTab !== 'winners')
            <button type="button" class="btn btn-sm btn-success fw-semibold js-open-test-game">
                <i class="bi bi-play-circle-fill me-1"></i> Test Game
            </button>
        @endif
        <a href="{{ route('games.index') }}" target="_blank" class="btn btn-sm btn-outline-success">
            <i class="bi bi-box-arrow-up-right me-1"></i> View /games
        </a>
    </div>
</div>

<ul class="nav nav-tabs mb-4">
    @foreach($gameTypes as $k => $label)
        @php $tabEnabled = ($configs[$k]['is_enabled'] ?? true) !== false; @endphp
        <li class="nav-item">
            <a class="nav-link {{ $activeTab === $k ? 'active fw-bold text-success' : 'text-muted' }}" href="{{ route('admin.games.index', ['tab' => $k]) }}">
                {{ $label }}
                <span class="badge bg-light text-dark border ms-1">{{ $rewards->where('game_type', $k)->count() }}</span>
                @if(!$tabEnabled)
                    <span class="badge bg-danger-subtle text-danger ms-1" style="font-size:10px;">Off</span>
                @endif
            </a>
        </li>
    @endforeach
    <li class="nav-item">
        <a class="nav-link {{ $activeTab === 'winners' ? 'active fw-bold text-success' : 'text-muted' }}" href="{{ route('admin.games.index', ['tab' => 'winners']) }}">
            Recent Winners
        </a>
    </li>
</ul>

@if($activeTab === 'winners')
    <div class="card">
        <div class="card-header fw-semibold bg-light">Recent Winners (Last 50)</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>User</th>
                        <th>Phone</th>
                        <th>Game</th>
                        <th>Won</th>
                        <th>Coupon</th>
                        <th>IP</th>
                        <th>Played At</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($plays as $p)
                        <tr>
                            <td>{{ $p->user->name ?? 'Guest' }}</td>
                            <td>{{ $p->phone ?? '—' }}</td>
                            <td>{{ $gameTypes[$p->game_type] ?? $p->game_type }}</td>
                            <td>{{ $p->reward_title }}</td>
                            <td><code>{{ $p->coupon_code }}</code></td>
                            <td>{{ $p->ip_address }}</td>
                            <td>{{ $p->played_at?->format('d M Y, h:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No plays recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@else
    @php
        $cfg = $configs[$activeTab] ?? [];
        $gameEnabled = ($cfg['is_enabled'] ?? true) !== false;
    @endphp

    {{-- Per-Game Configuration --}}
    <div class="card mb-4">
        <div class="card-header fw-semibold bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span>{{ $gameTypes[$activeTab] }} — Settings</span>
                <span class="badge {{ $gameEnabled ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                    {{ $gameEnabled ? 'Enabled' : 'Disabled' }}
                </span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <form action="{{ route('admin.games.toggle', $activeTab) }}" method="POST" class="mb-0 js-toggle-game-form">
                    @csrf
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_enabled" value="1" id="gameEnabledToggle" @checked($gameEnabled)>
                        <label class="form-check-label small fw-semibold {{ $gameEnabled ? 'text-success' : 'text-danger' }}" for="gameEnabledToggle">
                            {{ $gameEnabled ? 'Active on Storefront' : 'Hidden on Storefront' }}
                        </label>
                    </div>
                </form>
                <button type="button" class="btn btn-sm btn-outline-success fw-semibold js-open-test-game">
                    <i class="bi bi-play-circle me-1"></i> Test {{ $gameTypes[$activeTab] }}
                </button>
            </div>
        </div>
        <div class="card-body">
            <form action="{{ route('admin.games.config', $activeTab) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Game Modal Title</label>
                        <input type="text" name="modal_title" class="form-control form-control-sm" value="{{ $cfg['modal_title'] ?? $gameTypes[$activeTab] }}">
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Game Modal Description</label>
                        <input type="text" name="modal_desc" class="form-control form-control-sm" value="{{ $cfg['modal_desc'] ?? '' }}" placeholder="Short instruction shown to the player">
                    </div>
                </div>

                @if($activeTab === 'mystery_box')
                    <div class="row g-3 mb-3">
                        @for($i = 0; $i < 3; $i++)
                            @php $box = $cfg['boxes'][$i] ?? []; @endphp
                            <div class="col-md-4">
                                <div class="border rounded p-3 bg-light h-100">
                                    <div class="fw-semibold small mb-2">Mystery Box {{ $i + 1 }}</div>
                                    <div class="mb-2">
                                        <label class="form-label small">Box Title</label>
                                        <input type="text" name="boxes[{{ $i }}][title]" class="form-control form-control-sm" value="{{ $box['title'] ?? 'Gift Box ' . ($i + 1) }}" required>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small">Assigned Gift / Reward</label>
                                        <select name="boxes[{{ $i }}][reward_id]" class="form-select form-select-sm">
                                            <option value="">-- Random Active Reward --</option>
                                            @foreach($rewards as $rw)
                                                <option value="{{ $rw->id }}" @selected(($box['reward_id'] ?? null) == $rw->id)>{{ $rw->title }} ({{ $rw->coupon_code }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="form-label small">Box Image (Optional)</label>
                                        @if(!empty($box['image']))
                                            <div class="mb-1"><img src="{{ image_url($box['image']) }}" alt="Box" class="rounded" style="height:44px;object-fit:cover;"></div>
                                        @endif
                                        <input type="file" name="boxes[{{ $i }}][image]" class="form-control form-control-sm" accept="image/*">
                                    </div>
                                </div>
                            </div>
                        @endfor
                    </div>
                @elseif($activeTab === 'quiz')
                    <div class="row g-3 mb-3">
                        @for($i = 0; $i < 3; $i++)
                            @php $q = $cfg['questions'][$i] ?? []; @endphp
                            <div class="col-md-4">
                                <div class="border rounded p-3 bg-light h-100">
                                    <div class="fw-semibold small mb-2">Step {{ $i + 1 }} Question</div>
                                    <div class="mb-2">
                                        <input type="text" name="questions[{{ $i }}][question]" class="form-control form-control-sm" value="{{ $q['question'] ?? 'Question ' . ($i + 1) }}" placeholder="Question {{ $i + 1 }}" required>
                                    </div>
                                    @for($o = 0; $o < 4; $o++)
                                        <div class="input-group input-group-sm mb-1">
                                            <span class="input-group-text">
                                                <input class="form-check-input mt-0" type="radio" name="questions[{{ $i }}][correct]" value="{{ $o }}" @checked(($q['correct'] ?? 0) == $o)>
                                            </span>
                                            <input type="text" name="questions[{{ $i }}][options][{{ $o }}]" class="form-control" value="{{ $q['options'][$o] ?? 'Option ' . ($o + 1) }}" required>
                                        </div>
                                    @endfor
                                    <small class="text-muted">Select radio button for the correct answer.</small>
                                </div>
                            </div>
                        @endfor
                    </div>
                @elseif($activeTab === 'scratch_card')
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Scratch Cover Color (Hex or CSS Gradient)</label>
                            <input type="text" name="scratch_color" class="form-control form-control-sm" value="{{ $cfg['scratch_color'] ?? '#d49b24' }}" placeholder="#d49b24 or linear-gradient(...)">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Scratch Overlay Text</label>
                            <input type="text" name="scratch_text" class="form-control form-control-sm" value="{{ $cfg['scratch_text'] ?? 'Scratch Here to Reveal!' }}">
                        </div>
                    </div>
                @elseif($activeTab === 'spin_wheel')
                    <div class="alert alert-info py-2 small mb-3">
                        Every active reward added below for <strong>Spin &amp; Win Wheel</strong> becomes a live slice on the wheel with its own <strong>Color (Hex/Gradient)</strong>, <strong>Image</strong>, and <strong>Reward</strong>.
                    </div>
                @elseif($activeTab === 'memory_match')
                    <div class="alert alert-info py-2 small mb-3">
                        <strong>Botanical Memory Match</strong> automatically pulls random ingredients (with their images) from your Ingredients table.
                    </div>
                @endif

                <button type="submit" class="btn btn-sm btn-dark fw-semibold">Save {{ $gameTypes[$activeTab] }} Settings</button>
            </form>
        </div>
    </div>

    {{-- Add Reward for Active Tab --}}
    <div class="card mb-4">
        <div class="card-header fw-semibold bg-light">Add Reward to {{ $gameTypes[$activeTab] }}</div>
        <div class="card-body">
            <form action="{{ route('admin.games.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="game_type" value="{{ $activeTab }}">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Reward Title *</label>
                        <input type="text" name="title" class="form-control form-control-sm" placeholder="e.g. 10% OFF or Free Amla" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Subtitle</label>
                        <input type="text" name="subtitle" class="form-control form-control-sm" placeholder="On orders above ₹499">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Reward Type *</label>
                        <select name="reward_type" class="form-select form-select-sm" required>
                            <option value="coupon">Discount Coupon</option>
                            <option value="free_product">Free Product</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Coupon Code *</label>
                        <input type="text" name="coupon_code" class="form-control form-control-sm" placeholder="SPIN10" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Win Weight</label>
                        <input type="number" name="weight" class="form-control form-control-sm" value="10" min="1" max="1000">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Valid Days</label>
                        <input type="number" name="valid_days" class="form-control form-control-sm" placeholder="30" min="1" max="3650">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Section Color (Hex / Gradient)</label>
                        <input type="text" name="color" class="form-control form-control-sm" placeholder="#ef4444 or linear-gradient(...)">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Reward / Slice Image</label>
                        <input type="file" name="image" class="form-control form-control-sm" accept="image/*">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="grActiveNew" checked>
                            <label class="form-check-label small" for="grActiveNew">Active</label>
                        </div>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-sm btn-success w-100 fw-semibold">Add Reward</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Rewards Table for Active Tab --}}
    <div class="card">
        <div class="card-header fw-semibold bg-light">{{ $gameTypes[$activeTab] }} Rewards ({{ $tabRewards->count() }})</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Image</th>
                        <th>Color</th>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Coupon</th>
                        <th>Weight</th>
                        <th>Valid Days</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tabRewards as $r)
                        <tr>
                            <td>
                                @if($r->image)
                                    <img src="{{ image_url($r->image) }}" alt="{{ $r->title }}" class="rounded" style="width:40px;height:40px;object-fit:cover;">
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if($r->color)
                                    <span class="d-inline-block rounded border" style="width:22px;height:22px;background:{{ $r->color }};vertical-align:middle;" title="{{ $r->color }}"></span>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $r->title }}</div>
                                @if($r->subtitle)<div class="text-muted" style="font-size:11px;">{{ $r->subtitle }}</div>@endif
                            </td>
                            <td>{{ $r->reward_type === 'free_product' ? 'Free Product' : 'Coupon' }}</td>
                            <td><code>{{ $r->coupon_code }}</code></td>
                            <td>{{ $r->weight }}</td>
                            <td>{{ $r->valid_days ? $r->valid_days . 'd' : 'No expiry' }}</td>
                            <td><span class="badge {{ $r->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ $r->is_active ? 'Active' : 'Hidden' }}</span></td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editRewardModal{{ $r->id }}"><i class="bi bi-pencil"></i></button>
                                <form action="{{ route('admin.games.destroy', $r) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete reward?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">No rewards configured for this game yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @foreach($tabRewards as $r)
    <div class="modal fade" id="editRewardModal{{ $r->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="{{ route('admin.games.update', $r) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="game_type" value="{{ $r->game_type }}">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Edit Reward</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Reward Type *</label>
                            <select name="reward_type" class="form-select form-select-sm" required>
                                <option value="coupon" @selected($r->reward_type === 'coupon')>Discount Coupon</option>
                                <option value="free_product" @selected($r->reward_type === 'free_product')>Free Product</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Section Color (Hex / Gradient)</label>
                            <input type="text" name="color" class="form-control form-control-sm" value="{{ $r->color }}" placeholder="#ef4444 or linear-gradient(...)">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Reward Title *</label>
                            <input type="text" name="title" class="form-control form-control-sm" value="{{ $r->title }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Subtitle</label>
                            <input type="text" name="subtitle" class="form-control form-control-sm" value="{{ $r->subtitle }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Fastrr Coupon Code *</label>
                            <input type="text" name="coupon_code" class="form-control form-control-sm" value="{{ $r->coupon_code }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Weight</label>
                            <input type="number" name="weight" class="form-control form-control-sm" value="{{ $r->weight }}" min="1" max="1000">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Valid Days</label>
                            <input type="number" name="valid_days" class="form-control form-control-sm" value="{{ $r->valid_days }}" min="1" max="3650">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Replace Image (Optional)</label>
                            <input type="file" name="image" class="form-control form-control-sm" accept="image/*">
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="editActive{{ $r->id }}" @checked($r->is_active)>
                                <label class="form-check-label small" for="editActive{{ $r->id }}">Active</label>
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
    @endforeach
    @include('admin.games.partials.test-modal')
    <script nonce="{{ $cspNonce }}">
    document.querySelectorAll('.js-toggle-game-form input[type="checkbox"]').forEach(function (el) {
        el.addEventListener('change', function () {
            this.closest('form')?.submit();
        });
    });
    </script>
@endif
@endsection
