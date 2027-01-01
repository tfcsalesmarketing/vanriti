<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ store_name() }} Admin</title>
    <meta name="theme-color" content="#263D25">
    <link rel="icon" href="{{ brand_favicon_url() }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ brand_favicon_url() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=1.7">
    <script nonce="{{ $cspNonce }}">
        try {
            if (localStorage.getItem('admin_sidebar_collapsed') === 'true') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        } catch (e) {}
    </script>
    @stack('styles')
</head>
<body>
    <div class="admin-wrapper">
        <aside class="admin-sidebar" id="adminSidebar">
            @php
                $_adminLogo = brand_logo_path();
            @endphp
            <div class="sidebar-brand d-flex align-items-center justify-content-between">
                <a href="{{ route('admin.dashboard') }}" class="d-inline-flex align-items-center text-decoration-none">
                    @if ($_adminLogo)
                        <img src="{{ image_url($_adminLogo) }}" alt="{{ store_name() }}" class="brand-logo">
                    @else
                        <span class="brand-text">{{ strtoupper(store_name()) }}</span>
                    @endif
                </a>
                <button class="btn btn-sm btn-link text-muted p-1 d-none d-lg-inline-flex align-items-center justify-content-center sidebar-close-btn" id="sidebarDesktopClose" type="button" title="Collapse Sidebar" style="border-radius: 8px; width: 32px; height: 32px; text-decoration: none;">
                    <i class="bi bi-layout-sidebar-inset" style="font-size: 1.15rem;"></i>
                </button>
            </div>
            <nav class="sidebar-nav">
                @include('admin.partials.sidebar-nav')
            </nav>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <button class="btn btn-link text-dark p-1 me-2 admin-sidebar-toggle-btn d-inline-flex align-items-center justify-content-center" id="sidebarToggle" type="button" aria-label="Toggle Navigation" title="Toggle Sidebar">
                    <i class="bi bi-list fs-4"></i>
                </button>
                <div class="topbar-title me-auto">
                    <h5>@yield('title', 'Dashboard')</h5>
                </div>

                {{-- Universal Quick Jump / Search Trigger --}}
                <div class="topbar-search-trigger d-none d-md-flex" data-bs-toggle="modal" data-bs-target="#adminCommandPaletteModal" title="Quick Navigation (Ctrl+K)">
                    <i class="bi bi-search"></i>
                    <span>Quick jump to...</span>
                    <kbd class="ms-auto">Ctrl K</kbd>
                </div>

                <div class="d-flex align-items-center gap-2">
                    @if (auth('admin')->user()->hasPermission(['view-whatsapp-inbox', 'manage-whatsapp-inbox']))
                        @php
                            $_topbarWaUnread = (int) \App\Models\WhatsAppConversation::sum('unread_count');
                        @endphp
                        <div class="dropdown">
                            <button class="btn btn-light-sm position-relative d-inline-flex align-items-center justify-content-center" type="button"
                                    id="waAlertMenuBtn" data-bs-toggle="dropdown" aria-expanded="false"
                                    title="WhatsApp Live Alerts" style="width: 36px; height: 36px; padding: 0;">
                                <i class="bi bi-whatsapp" style="color: #25D366; font-size: 1.05rem;"></i>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger {{ $_topbarWaUnread > 0 ? '' : 'd-none' }}"
                                      data-wa-unread-badge="topbar" style="font-size: 0.62rem; padding: 0.25em 0.45em;">
                                    {{ $_topbarWaUnread > 99 ? '99+' : $_topbarWaUnread }}
                                </span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="min-width: 250px;">
                                <li class="px-2 py-1 border-bottom mb-1">
                                    <div class="fw-semibold small text-dark d-flex align-items-center justify-content-between">
                                        <span><i class="bi bi-whatsapp text-success me-1"></i>WhatsApp Alerts</span>
                                        <span class="badge bg-success-subtle text-success-emphasis" id="waAlertStatusPill">Live</span>
                                    </div>
                                </li>
                                <li>
                                    <a href="{{ route('admin.whatsapp.inbox') }}" class="dropdown-item rounded py-2 small">
                                        <i class="bi bi-chat-dots me-2 text-success"></i>Open Live Chat Inbox
                                    </a>
                                </li>
                                <li>
                                    <button type="button" class="dropdown-item rounded py-2 small" id="waToggleSoundBtn">
                                        <i class="bi bi-volume-up me-2 text-primary" id="waToggleSoundIcon"></i>
                                        <span id="waToggleSoundLabel">Sound Chime: ON</span>
                                    </button>
                                </li>
                                <li>
                                    <button type="button" class="dropdown-item rounded py-2 small" id="waEnableDesktopBtn">
                                        <i class="bi bi-bell me-2 text-warning"></i>
                                        <span id="waEnableDesktopLabel">Enable Desktop Alerts</span>
                                    </button>
                                </li>
                            </ul>
                        </div>
                    @endif
                    <a href="{{ route('home') }}" target="_blank" class="btn btn-light-sm d-none d-sm-inline-flex align-items-center gap-1.5" title="View Storefront">
                        <i class="bi bi-shop text-success"></i>
                        <span class="d-none d-md-inline">Live Store</span>
                        <i class="bi bi-arrow-up-right small text-muted"></i>
                    </a>

                    <div class="dropdown">
                        <button class="btn btn-light-sm dropdown-toggle d-flex align-items-center gap-2" type="button"
                                data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="avatar-circle">{{ strtoupper(substr(auth('admin')->user()->name, 0, 1)) }}</span>
                            <span class="d-none d-sm-inline fw-semibold small">{{ auth('admin')->user()->name }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" style="min-width: 200px;">
                            <li class="px-3 py-2 border-bottom">
                                <div class="fw-semibold small">{{ auth('admin')->user()->name }}</div>
                                <div class="text-muted small" style="font-size:0.75rem;">{{ auth('admin')->user()->email }}</div>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item py-2" data-bs-toggle="modal" data-bs-target="#adminChangePasswordModal">
                                    <i class="bi bi-shield-lock me-2 text-muted"></i>Change Password
                                </button>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <form method="POST" action="{{ route('admin.logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger py-2"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </header>

            <main class="admin-content">
                @if (session('success'))
                    <div class="vr-toast-container" id="vrToasts">
                        <div class="vr-toast vr-toast-success show" role="alert">
                            <div class="vr-toast-icon"><i class="bi bi-check-circle-fill"></i></div>
                            <div class="vr-toast-body">{{ session('success') }}</div>
                            <button type="button" class="vr-toast-close" data-bs-dismiss="alert" aria-label="Close">&times;</button>
                        </div>
                    </div>
                @endif
                @if (session('error'))
                    <div class="vr-toast-container" id="vrToasts">
                        <div class="vr-toast vr-toast-error show" role="alert">
                            <div class="vr-toast-icon"><i class="bi bi-exclamation-circle-fill"></i></div>
                            <div class="vr-toast-body">{{ session('error') }}</div>
                            <button type="button" class="vr-toast-close" data-bs-dismiss="alert" aria-label="Close">&times;</button>
                        </div>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="vr-toast-container" id="vrToasts">
                        <div class="vr-toast vr-toast-error show" role="alert">
                            <div class="vr-toast-icon"><i class="bi bi-exclamation-circle-fill"></i></div>
                            <div class="vr-toast-body">
                                <strong>Please fix the following:</strong>
                                <ul class="mb-0 mt-1 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                            <button type="button" class="vr-toast-close" data-bs-dismiss="alert" aria-label="Close">&times;</button>
                        </div>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <div class="admin-sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="modal fade" id="adminChangePasswordModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Change Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('admin.password.change') }}">
                    @csrf
                    <div class="modal-body">
                        @if ($errors->has('current_password') || $errors->has('new_password'))
                            <div class="alert alert-danger py-2 small">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Current Password</label>
                            <input type="password" name="current_password" class="form-control form-control-sm" required autocomplete="current-password">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">New Password</label>
                            <input type="password" name="new_password" class="form-control form-control-sm" required minlength="8" autocomplete="new-password">
                            <div class="form-text">Minimum 8 characters.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Confirm New Password</label>
                            <input type="password" name="new_password_confirmation" class="form-control form-control-sm" required autocomplete="new-password">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-primary">Update Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Universal Command Palette Modal --}}
    <div class="modal fade command-palette-modal" id="adminCommandPaletteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content shadow-lg">
                <div class="command-palette-input-wrap">
                    <i class="bi bi-search"></i>
                    <input type="text" id="commandPaletteSearch" class="command-palette-input" placeholder="Type a destination or shortcut... (e.g. orders, products, settings)" autocomplete="off">
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="command-palette-results" id="commandPaletteResults">
                    <div class="command-palette-group-title">Primary Navigation</div>
                    <a href="{{ route('admin.dashboard') }}" class="command-palette-item" data-keywords="dashboard stats analytics home">
                        <i class="bi bi-grid-1x2"></i><span>Dashboard</span><span class="item-meta">Main Overview</span>
                    </a>
                    @if (auth('admin')->user()->hasPermission('manage-orders'))
                    <a href="{{ route('admin.orders.create') }}" class="command-palette-item" data-keywords="create manual order booking new">
                        <i class="bi bi-cart-plus"></i><span>Create Manual Order</span><span class="item-meta">New Order</span>
                    </a>
                    <a href="{{ route('admin.orders.index') }}" class="command-palette-item" data-keywords="orders ekart shipments sales">
                        <i class="bi bi-cart-check"></i><span>Orders</span><span class="item-meta">Manage & Ship</span>
                    </a>
                    <a href="{{ route('admin.orders.label-cropper') }}" class="command-palette-item" data-keywords="label cropper thermal meesho flipkart amazon shipping barcode cut crop 4x6">
                        <i class="bi bi-scissors"></i><span>Shipping Label Cropper</span><span class="item-meta">4x6 Thermal</span>
                    </a>
                    @endif
                    @if (auth('admin')->user()->hasPermission('manage-products'))
                    <a href="{{ route('admin.products.index') }}" class="command-palette-item" data-keywords="products catalog items sku">
                        <i class="bi bi-box-seam"></i><span>Products</span><span class="item-meta">Catalogue</span>
                    </a>
                    @endif
                    @if (auth('admin')->user()->hasPermission('manage-inventory'))
                    <a href="{{ route('admin.inventory.index') }}" class="command-palette-item" data-keywords="inventory stock alerts count">
                        <i class="bi bi-box2"></i><span>Inventory</span><span class="item-meta">Stock Alerts</span>
                    </a>
                    @endif
                    @if (auth('admin')->user()->hasPermission('manage-customers'))
                    <a href="{{ route('admin.customers.index') }}" class="command-palette-item" data-keywords="customers users shoppers">
                        <i class="bi bi-people"></i><span>Customers</span><span class="item-meta">User Directory</span>
                    </a>
                    <a href="{{ route('admin.carts.index') }}" class="command-palette-item" data-keywords="carts abandoned recovery wishlist">
                        <i class="bi bi-cart"></i><span>Abandoned Carts</span><span class="item-meta">Retention</span>
                    </a>
                    <a href="{{ route('admin.push.index') }}" class="command-palette-item" data-keywords="push web notifications campaigns broadcast subscribers alerts vapid">
                        <i class="bi bi-bell"></i><span>Push Notifications</span><span class="item-meta">Web Push Broadcast</span>
                    </a>
                    @endif
                    @if (auth('admin')->user()->hasPermission('manage-settings'))
                    <a href="{{ route('admin.settings.index') }}" class="command-palette-item" data-keywords="settings configuration whatsapp razorpay ekart">
                        <i class="bi bi-gear"></i><span>Settings</span><span class="item-meta">Store Config</span>
                    </a>
                    @endif

                    <div class="command-palette-group-title mt-2">External Links</div>
                    <a href="{{ route('home') }}" target="_blank" class="command-palette-item" data-keywords="storefront shop live website home">
                        <i class="bi bi-shop"></i><span>Visit Live Storefront</span><i class="bi bi-arrow-up-right ms-auto text-muted small"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script nonce="{{ $cspNonce }}" src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script nonce="{{ $cspNonce }}" src="{{ asset('js/admin.js') }}?v=1.5"></script>

    @if (auth('admin')->user()->hasPermission(['view-whatsapp-inbox', 'manage-whatsapp-inbox']))
        <div id="waLiveToastContainer" style="position:fixed;right:20px;bottom:20px;z-index:10050;display:flex;flex-direction:column;gap:10px;max-width:350px;width:calc(100vw - 40px);pointer-events:none;"></div>
        <script nonce="{{ $cspNonce }}">
        (function () {
            const pollUrl = @json(route('admin.whatsapp.inbox.notifications'));
            const inboxBaseUrl = @json(route('admin.whatsapp.inbox'));
            const STORAGE_LAST_ID = 'vr_wa_last_inbound_id';
            const STORAGE_SOUND = 'vr_wa_sound_enabled';
            const baseTitle = document.title.replace(/^\(\d+\)\s+/, '');
            const urlParams = new URLSearchParams(window.location.search);
            const onInboxPage = window.location.pathname.replace(/\/+$/, '').endsWith('/admin/whatsapp/inbox');
            const currentConvId = onInboxPage ? (urlParams.get('conversation_id') || urlParams.get('conversation') || '') : '';

            let lastSeenId = parseInt(localStorage.getItem(STORAGE_LAST_ID) || '0', 10) || 0;
            let initialized = false;
            let soundEnabled = localStorage.getItem(STORAGE_SOUND) !== '0';
            let audioCtx = null;

            function esc(str) {
                const d = document.createElement('div');
                d.textContent = String(str == null ? '' : str);
                return d.innerHTML;
            }

            function syncSoundUi() {
                const lbl = document.getElementById('waToggleSoundLabel');
                const ico = document.getElementById('waToggleSoundIcon');
                if (lbl) lbl.textContent = soundEnabled ? 'Sound Chime: ON' : 'Sound Chime: OFF';
                if (ico) ico.className = soundEnabled ? 'bi bi-volume-up me-2 text-primary' : 'bi bi-volume-mute me-2 text-muted';
            }

            function syncDesktopUi() {
                const lbl = document.getElementById('waEnableDesktopLabel');
                if (!lbl) return;
                if (!('Notification' in window)) {
                    lbl.textContent = 'Desktop Alerts Unsupported';
                } else if (Notification.permission === 'granted') {
                    lbl.textContent = 'Desktop Alerts: Enabled';
                } else if (Notification.permission === 'denied') {
                    lbl.textContent = 'Desktop Alerts Blocked';
                } else {
                    lbl.textContent = 'Enable Desktop Alerts';
                }
            }

            function playChime() {
                if (!soundEnabled) return;
                try {
                    const AC = window.AudioContext || window.webkitAudioContext;
                    if (!AC) return;
                    if (!audioCtx) audioCtx = new AC();
                    if (audioCtx.state === 'suspended') audioCtx.resume();
                    const now = audioCtx.currentTime;
                    [660, 880].forEach(function (freq, idx) {
                        const osc = audioCtx.createOscillator();
                        const gain = audioCtx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(freq, now + idx * 0.13);
                        gain.gain.setValueAtTime(0.001, now + idx * 0.13);
                        gain.gain.exponentialRampToValueAtTime(0.11, now + idx * 0.13 + 0.02);
                        gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.13 + 0.22);
                        osc.connect(gain);
                        gain.connect(audioCtx.destination);
                        osc.start(now + idx * 0.13);
                        osc.stop(now + idx * 0.13 + 0.25);
                    });
                } catch (e) {}
            }

            function updateBadges(totalUnread) {
                const count = Math.max(0, parseInt(totalUnread || 0, 10) || 0);
                document.querySelectorAll('[data-wa-unread-badge]').forEach(function (el) {
                    const kind = el.getAttribute('data-wa-unread-badge');
                    if (count > 0) {
                        el.textContent = (kind === 'topbar' && count > 99) ? '99+' : String(count);
                        el.classList.remove('d-none');
                    } else {
                        el.textContent = '0';
                        el.classList.add('d-none');
                    }
                });
                document.title = count > 0 ? '(' + count + ') ' + baseTitle : baseTitle;
            }

            function showToast(msg) {
                const container = document.getElementById('waLiveToastContainer');
                if (!container) return;

                const card = document.createElement('div');
                card.style.cssText = 'pointer-events:auto;background:#ffffff;border:1px solid #d1fae5;border-left:4px solid #25D366;border-radius:12px;box-shadow:0 12px 32px rgba(15,23,42,0.16);padding:12px 14px;display:flex;gap:10px;align-items:flex-start;transform:translateY(14px);opacity:0;transition:transform .25s ease,opacity .25s ease;';
                card.innerHTML =
                    '<div style="width:36px;height:36px;border-radius:50%;background:#e7f8ee;color:#15803d;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1.1rem;">' +
                        '<i class="bi bi-whatsapp"></i>' +
                    '</div>' +
                    '<div style="flex:1;min-width:0;">' +
                        '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">' +
                            '<strong style="font-size:0.84rem;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + esc(msg.contact_name) + '</strong>' +
                            '<span style="font-size:0.68rem;color:#64748b;flex-shrink:0;">' + esc(msg.time) + '</span>' +
                        '</div>' +
                        '<div style="font-size:0.72rem;color:#64748b;margin-top:1px;">' + esc(msg.phone) + '</div>' +
                        '<div style="font-size:0.8rem;color:#1e293b;margin-top:5px;line-height:1.35;word-break:break-word;">' + esc(msg.preview) + '</div>' +
                        '<div style="margin-top:8px;">' +
                            '<a href="' + esc(msg.url || inboxBaseUrl) + '" class="btn btn-sm btn-success py-0 px-2" style="font-size:0.72rem;border-radius:999px;">Open Chat &rarr;</a>' +
                        '</div>' +
                    '</div>' +
                    '<button type="button" aria-label="Close" style="background:none;border:0;color:#94a3b8;font-size:1.1rem;line-height:1;padding:0;cursor:pointer;">&times;</button>';

                const closeBtn = card.querySelector('button');
                const dismiss = function () {
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(10px)';
                    setTimeout(function () { card.remove(); }, 250);
                };
                if (closeBtn) closeBtn.addEventListener('click', dismiss);

                container.appendChild(card);
                requestAnimationFrame(function () {
                    card.style.transform = 'translateY(0)';
                    card.style.opacity = '1';
                });

                setTimeout(dismiss, 10000);
            }

            function showDesktopNotification(msg) {
                if (!('Notification' in window) || Notification.permission !== 'granted') return;
                try {
                    const n = new Notification('WhatsApp from ' + msg.contact_name, {
                        body: msg.preview,
                        tag: 'vr-wa-' + msg.id
                    });
                    n.onclick = function () {
                        window.focus();
                        window.location.href = msg.url || inboxBaseUrl;
                        n.close();
                    };
                } catch (e) {}
            }

            let inFlight = false;
            function pollWhatsAppAlerts() {
                if (inFlight || document.hidden) return;
                inFlight = true;
                fetch(pollUrl + '?after_message_id=' + encodeURIComponent(initialized ? lastSeenId : 0), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (!data || !data.success) return;

                    updateBadges(data.total_unread);

                    const latestId = parseInt(data.latest_message_id || 0, 10) || 0;
                    if (!initialized) {
                        initialized = true;
                        if (lastSeenId === 0 || latestId > lastSeenId) {
                            lastSeenId = latestId;
                            localStorage.setItem(STORAGE_LAST_ID, String(lastSeenId));
                        }
                        return;
                    }

                    if (Array.isArray(data.new_messages) && data.new_messages.length > 0) {
                        let alerted = false;
                        data.new_messages.forEach(function (msg) {
                            if (msg.id <= lastSeenId) return;
                            lastSeenId = Math.max(lastSeenId, msg.id);
                            localStorage.setItem(STORAGE_LAST_ID, String(lastSeenId));

                            const viewingThisChat = onInboxPage && String(msg.conversation_id) === String(currentConvId) && !document.hidden;
                            if (!viewingThisChat) {
                                showToast(msg);
                                showDesktopNotification(msg);
                                alerted = true;
                            }
                        });
                        if (alerted) playChime();
                    } else if (latestId > lastSeenId) {
                        lastSeenId = latestId;
                        localStorage.setItem(STORAGE_LAST_ID, String(lastSeenId));
                    }
                })
                .catch(function () {})
                .finally(function () { inFlight = false; });
            }

            syncSoundUi();
            syncDesktopUi();

            const soundBtn = document.getElementById('waToggleSoundBtn');
            if (soundBtn) {
                soundBtn.addEventListener('click', function () {
                    soundEnabled = !soundEnabled;
                    localStorage.setItem(STORAGE_SOUND, soundEnabled ? '1' : '0');
                    syncSoundUi();
                    if (soundEnabled) playChime();
                });
            }

            const desktopBtn = document.getElementById('waEnableDesktopBtn');
            if (desktopBtn) {
                desktopBtn.addEventListener('click', function () {
                    if (!('Notification' in window)) return;
                    Notification.requestPermission().then(syncDesktopUi).catch(function () {});
                });
            }

            // First seed poll shortly after load, then every 6 seconds
            setTimeout(pollWhatsAppAlerts, 1200);
            setInterval(pollWhatsAppAlerts, 6000);
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) pollWhatsAppAlerts();
            });
        })();
        </script>
    @endif
    @stack('scripts')
</body>
</html>