@extends('admin.layouts.app')

@section('title', 'Settings')

@section('content')
<style>
    .table-card { margin-bottom: 1.25rem; border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.03); }
    .table-card .card-header { background: #f8fafc; font-weight: 600; border-bottom: 1px solid #e5e7eb; padding: 0.75rem 1rem; }
    .table-card .card-body .row { align-items: stretch; }
    .table-card .card-body .row > [class*="col-"] { display: flex; flex-direction: column; }
    @media (min-width: 992px) {
        .table-card .card-body .row > [class*="col-"] { flex: 0 0 25%; max-width: 25%; }
    }
    .table-card .card-body textarea.form-control { min-height: 38px; height: 38px; resize: vertical; }
    .table-card .form-check.form-switch { background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 8px; padding: 0.6rem 0.75rem 0.6rem 2.75rem; flex: 1 1 auto; display: flex; align-items: center; }
</style>
@php
    $renderSettingField = function ($setting) {
        $key = $setting->key;
        $label = $setting->label;
        $type = $setting->type;
        $val = setting($key);
@endphp
    @if ($type === 'boolean')
        <div class="p-2.5 rounded-3 border bg-light-subtle h-100 d-flex align-items-center justify-content-between">
            <div class="pe-2">
                <label class="form-check-label small fw-semibold cursor-pointer d-block mb-0.5" for="setting_{{ $key }}">
                    {{ $label }}
                </label>
                <code class="text-muted small" style="font-size: 0.70rem;">{{ $key }}</code>
            </div>
            <div class="form-check form-switch m-0 ps-0">
                <input type="checkbox" class="form-check-input" style="width: 2.2em; height: 1.2em; cursor: pointer;"
                    name="{{ $key }}" id="setting_{{ $key }}" value="1"
                    {{ $val === '1' || $val === true ? 'checked' : '' }}>
            </div>
        </div>
    @else
        <div>
            <div class="d-flex align-items-center justify-content-between mb-1">
                <label class="form-label small fw-semibold text-muted mb-0">{{ $label }}</label>
                <code class="text-muted" style="font-size: 0.70rem;">{{ $key }}</code>
            </div>
            @if ($type === 'textarea')
                <textarea name="{{ $key }}" class="form-control form-control-sm" rows="3">{{ $val }}</textarea>
            @elseif ($type === 'select')
                @if ($key === 'delhivery_environment')
                    <select name="{{ $key }}" class="form-select form-select-sm">
                        <option value="production" {{ $val === 'production' || blank($val) ? 'selected' : '' }}>Production (track.delhivery.com)</option>
                        <option value="staging" {{ $val === 'staging' ? 'selected' : '' }}>Staging / Sandbox (staging-express.delhivery.com)</option>
                    </select>
                @elseif ($key === 'fast_checkout_environment')
                    <select name="{{ $key }}" class="form-select form-select-sm">
                        <option value="production" {{ $val === 'production' || blank($val) ? 'selected' : '' }}>Production (checkout-api.shiprocket.com)</option>
                        <option value="staging" {{ $val === 'staging' ? 'selected' : '' }}>Staging / Sandbox (fastrr-api-dev.pickrr.com)</option>
                    </select>
                @elseif ($key === 'delhivery_shipping_mode')
                    <select name="{{ $key }}" class="form-select form-select-sm">
                        <option value="Surface" {{ $val === 'Surface' || blank($val) ? 'selected' : '' }}>Surface</option>
                        <option value="Express" {{ $val === 'Express' ? 'selected' : '' }}>Express (Air)</option>
                    </select>
                @else
                    <select name="{{ $key }}" class="form-select form-select-sm">
                        <option value="inclusive" {{ $val === 'inclusive' ? 'selected' : '' }}>Inclusive</option>
                        <option value="exclusive" {{ $val === 'exclusive' ? 'selected' : '' }}>Exclusive</option>
                    </select>
                @endif
            @elseif ($type === 'password')
                <input type="password" name="{{ $key }}" class="form-control form-control-sm" value="" autocomplete="new-password"
                    placeholder="{{ blank($val) ? '' : '•••••••• (leave blank to keep unchanged)' }}">
            @else
                <input type="{{ $type === 'number' ? 'number' : ($type === 'email' ? 'email' : ($type === 'url' ? 'url' : 'text')) }}"
                    name="{{ $key }}" class="form-control form-control-sm" value="{{ $val }}"
                    step="{{ $type === 'number' ? 'any' : null }}">
            @endif
        </div>
    @endif
@php
    };

    $checkoutGroups = ['orders', 'shipping', 'tax', 'returns'];
    $storeGroups = ['general', 'seo'];
    $knownGroups = ['general', 'seo', 'orders', 'shipping', 'tax', 'returns', 'payment', 'fast_checkout', 'delhivery', 'whatsapp'];
    $otherGroups = $settingsGrouped->keys()->diff($knownGroups);
@endphp

<form method="POST" action="{{ route('admin.settings.update') }}">
    @csrf

    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="mb-0 fw-bold">Store Configuration &amp; Integrations</h5>
            <div class="text-muted small mt-0.5">Manage store preferences, Razorpay, WhatsApp Meta API, and Delhivery One logistics</div>
        </div>
        <div>
            <button type="submit" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1.5 shadow-sm px-3">
                <i class="bi bi-check2"></i><span>Save All Settings</span>
            </button>
        </div>
    </div>

    {{-- Modern Settings Navigation Tabs --}}
    <ul class="nav settings-nav-pills mb-4 flex-nowrap overflow-auto" id="settingsTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-store-btn" data-bs-toggle="pill" data-bs-target="#pane-store" type="button" role="tab">
                <i class="bi bi-shop"></i><span>Store Profile &amp; SEO</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-checkout-btn" data-bs-toggle="pill" data-bs-target="#pane-checkout" type="button" role="tab">
                <i class="bi bi-cart-check"></i><span>Orders, Shipping &amp; Tax</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-payment-btn" data-bs-toggle="pill" data-bs-target="#pane-payment" type="button" role="tab">
                <i class="bi bi-credit-card"></i><span>Payments &amp; Razorpay</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-fast-checkout-btn" data-bs-toggle="pill" data-bs-target="#pane-fast-checkout" type="button" role="tab">
                <i class="bi bi-lightning-charge"></i><span>Fast Checkout</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-delhivery-btn" data-bs-toggle="pill" data-bs-target="#pane-delhivery" type="button" role="tab">
                <i class="bi bi-truck"></i><span>Delhivery One</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-whatsapp-btn" data-bs-toggle="pill" data-bs-target="#pane-whatsapp" type="button" role="tab">
                <i class="bi bi-whatsapp"></i><span>WhatsApp Meta API</span>
            </button>
        </li>
        @if ($otherGroups->isNotEmpty())
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-other-btn" data-bs-toggle="pill" data-bs-target="#pane-other" type="button" role="tab">
                    <i class="bi bi-gear"></i><span>Other</span>
                </button>
            </li>
        @endif
    </ul>

    {{-- Tab Contents --}}
    <div class="tab-content" id="settingsTabContent">
        
        {{-- Pane 1: Store Profile & SEO --}}
        <div class="tab-pane fade show active" id="pane-store" role="tabpanel">
            <div class="card table-card mb-4">
                <div class="card-header d-flex align-items-center gap-2">
                    <i class="bi bi-shop text-muted"></i>
                    <span>Store Identity & Business Contact</span>
                </div>
                <div class="card-body p-3">
                    <div class="row g-3">
                        @if (isset($settingsGrouped['general']))
                            @foreach ($settingsGrouped['general'] as $setting)
                                <div class="{{ in_array($setting->type, ['textarea']) ? 'col-12' : 'col-12 col-md-6 col-lg-4' }}">
                                    @php $renderSettingField($setting); @endphp
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>

            @if (isset($settingsGrouped['seo']))
            <div class="card table-card">
                <div class="card-header d-flex align-items-center gap-2">
                    <i class="bi bi-search text-muted"></i>
                    <span>Search Engine Optimization & Meta CAPI Pixel</span>
                </div>
                <div class="card-body p-3">
                    <div class="row g-3">
                        @foreach ($settingsGrouped['seo'] as $setting)
                            <div class="col-12 col-md-6">
                                @php $renderSettingField($setting); @endphp
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
        </div>

        {{-- Pane 2: Orders, Shipping, Taxes & Returns (Consolidates 4 micro-groups into 1 cohesive hub) --}}
        <div class="tab-pane fade" id="pane-checkout" role="tabpanel">
            <div class="card table-card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-sliders2 text-muted"></i>
                        <span>Checkout Rules, Delivery Charges, GST & Returns</span>
                    </div>
                    <span class="badge bg-light text-muted border">Unified Checkout Policies</span>
                </div>
                <div class="card-body p-3">
                    {{-- 1. Order Policies --}}
                    @if (isset($settingsGrouped['orders']))
                        <div class="settings-section-header">
                            <span class="avatar-circle" style="width:26px; height:26px; font-size:0.75rem; background: var(--vanriti-green-lighter); color: var(--vanriti-green);">
                                <i class="bi bi-cart"></i>
                            </span>
                            <h6>Order Limits & Confirmation Rules</h6>
                        </div>
                        <div class="row g-3 mb-4">
                            @foreach ($settingsGrouped['orders'] as $setting)
                                <div class="col-12 col-md-6">
                                    @php $renderSettingField($setting); @endphp
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- 2. Shipping & Delivery Charges --}}
                    @if (isset($settingsGrouped['shipping']))
                        <div class="settings-section-divider"></div>
                        <div class="settings-section-header">
                            <span class="avatar-circle" style="width:26px; height:26px; font-size:0.75rem; background:#EEF4FF; color:#3538CD;">
                                <i class="bi bi-truck"></i>
                            </span>
                            <h6>Shipping Fees & Delivery Pincode Verification</h6>
                        </div>
                        <div class="row g-3 mb-4">
                            @foreach ($settingsGrouped['shipping'] as $setting)
                                <div class="{{ $setting->type === 'boolean' ? 'col-12 col-md-6' : 'col-12 col-md-4' }}">
                                    @php $renderSettingField($setting); @endphp
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- 3. Taxes & GST Configuration --}}
                    @if (isset($settingsGrouped['tax']))
                        <div class="settings-section-divider"></div>
                        <div class="settings-section-header">
                            <span class="avatar-circle" style="width:26px; height:26px; font-size:0.75rem; background:#ECFDF5; color:#047857;">
                                <i class="bi bi-receipt"></i>
                            </span>
                            <h6>Goods & Services Tax (GST)</h6>
                        </div>
                        <div class="row g-3 mb-4">
                            @foreach ($settingsGrouped['tax'] as $setting)
                                <div class="col-12 col-md-4">
                                    @php $renderSettingField($setting); @endphp
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- 4. Returns & Replacement Policy --}}
                    @if (isset($settingsGrouped['returns']))
                        <div class="settings-section-divider"></div>
                        <div class="settings-section-header">
                            <span class="avatar-circle" style="width:26px; height:26px; font-size:0.75rem; background:#FFFBEB; color:#B45309;">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </span>
                            <h6>Return Window & Customer Policy</h6>
                        </div>
                        <div class="row g-3" id="vrReturnsPolicySection">
                            @foreach ($settingsGrouped['returns'] as $setting)
                                <div class="{{ $setting->type === 'textarea' ? 'col-12' : 'col-12 col-md-6' }}">
                                    @php $renderSettingField($setting); @endphp
                                </div>
                            @endforeach
                        </div>
                        <link href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css" rel="stylesheet">
                        <script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js"></script>
                        <script nonce="{{ $cspNonce ?? '' }}">
                            document.addEventListener('DOMContentLoaded', function () {
                                const section = document.getElementById('vrReturnsPolicySection');
                                if (!section || typeof Quill === 'undefined') return;
                                section.querySelectorAll('textarea').forEach(function (ta) {
                                    const editorDiv = document.createElement('div');
                                    editorDiv.style.minHeight = '160px';
                                    editorDiv.style.background = '#ffffff';
                                    editorDiv.innerHTML = ta.value || '';
                                    ta.style.display = 'none';
                                    ta.parentNode.insertBefore(editorDiv, ta.nextSibling);

                                    const quill = new Quill(editorDiv, {
                                        theme: 'snow',
                                        modules: {
                                            toolbar: [
                                                [{ header: [2, 3, 4, false] }],
                                                ['bold', 'italic', 'underline'],
                                                [{ list: 'ordered' }, { list: 'bullet' }],
                                                ['link', 'clean']
                                            ]
                                        }
                                    });
                                    quill.on('text-change', function () {
                                        ta.value = quill.root.innerHTML;
                                    });
                                });
                            });
                        </script>
                    @endif
                </div>
            </div>
        </div>

        {{-- Pane 3: Payments & Razorpay --}}
        <div class="tab-pane fade" id="pane-payment" role="tabpanel">
            @if (isset($settingsGrouped['payment']))
                <div class="card table-card">
                    <div class="card-header d-flex align-items-center gap-2">
                        <i class="bi bi-credit-card text-muted"></i>
                        <span>Payment Gateways & Razorpay API</span>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            @foreach ($settingsGrouped['payment'] as $setting)
                                <div class="{{ $setting->type === 'boolean' ? 'col-12 col-md-4' : 'col-12 col-md-6' }}">
                                    @php $renderSettingField($setting); @endphp
                                </div>
                            @endforeach

                            <div class="col-12 mt-3">
                                <div class="alert alert-light border small mb-0 p-3 rounded-3">
                                    <div class="fw-semibold mb-1 text-dark"><i class="bi bi-broadcast me-1 text-primary"></i>Razorpay Webhook Callback URL</div>
                                    <span class="text-muted" style="font-size:0.75rem;">Add this Webhook URL in your Razorpay Dashboard (Settings &rarr; Webhooks) so orders are instantly captured even if mobile shoppers close the tab after paying via UPI (GPay/PhonePe/Paytm):</span>
                                    <div class="d-flex align-items-center gap-2 mt-1.5">
                                        <code class="bg-white px-2 py-1 rounded border w-100 font-monospace small" id="razorpay-webhook-url">{{ rtrim((string) config('app.url'), '/') . '/razorpay/webhook' }}</code>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('razorpay-webhook-url').textContent); if(window.vrToast) window.vrToast('Copied to clipboard!');" title="Copy Webhook URL"><i class="bi bi-clipboard"></i></button>
                                    </div>
                                    <small class="text-muted d-block mt-2" style="font-size:0.72rem; line-height:1.4;">
                                        <strong>Setup Instructions:</strong> In Razorpay Dashboard &rarr; <em>Settings</em> &rarr; <em>Webhooks</em> &rarr; <em>Add New Webhook</em>, paste the URL above, enter any secret you choose, and select Active Events: <code>payment.captured</code> and <code>payment.failed</code>. Then paste that exact secret into the <strong>Razorpay Webhook Secret</strong> field above and click <em>Save All Settings</em>.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Pane 3B: Shiprocket Fast Checkout --}}
        <div class="tab-pane fade" id="pane-fast-checkout" role="tabpanel">
            @if (isset($settingsGrouped['fast_checkout']))
                <div class="card table-card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-2.5">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-lightning-charge text-muted"></i>
                            <span>Shiprocket Fast Checkout (1-Click Headless Checkout)</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-xs btn-outline-primary btn-sm py-0.5 px-2" onclick="syncFastCheckoutCatalog(this)">
                                <i class="bi bi-arrow-repeat me-1"></i>Sync Catalog Now
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-success btn-sm py-0.5 px-2" onclick="testFastCheckout(this)">
                                <i class="bi bi-wifi me-1"></i>Test Connection
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            @foreach ($settingsGrouped['fast_checkout'] as $setting)
                                <div class="{{ $setting->type === 'boolean' ? 'col-12 col-md-6' : 'col-12 col-md-4' }}">
                                    @php $renderSettingField($setting); @endphp
                                </div>
                            @endforeach

                            <div class="col-12 mt-3">
                                @php
                                    $liveBaseUrl = rtrim((string) config('app.url'), '/');
                                    $fcWebhookSecret = (string) (secret_setting('fast_checkout_webhook_secret', '') ?: secret_setting('fast_checkout_api_secret', ''));
                                    $fcWebhookUrl = $liveBaseUrl . '/webhooks/fast-checkout';
                                    $fcAbandonWebhookUrl = $fcWebhookSecret !== ''
                                        ? $liveBaseUrl . '/webhooks/fast-checkout/abandoned?token=' . urlencode($fcWebhookSecret)
                                        : $liveBaseUrl . '/webhooks/fast-checkout/abandoned';
                                    $fcProductsUrl = $liveBaseUrl . '/fast-checkout/catalog/products';
                                    $fcCollectionsUrl = $liveBaseUrl . '/fast-checkout/catalog/collections';
                                    $fcCollectionProductsUrl = $liveBaseUrl . '/fast-checkout/catalog/collection-products';
                                @endphp
                                <div class="alert alert-light border small mb-0 p-3 rounded-3">
                                    <div class="fw-semibold mb-1 text-dark"><i class="bi bi-broadcast me-1 text-primary"></i>Shiprocket Fast Checkout Endpoints &amp; Webhook URLs</div>
                                    <span class="text-muted d-block mb-2" style="font-size:0.75rem;">Configure these neutral URLs in your Shiprocket Checkout seller dashboard (free of restricted keywords like shiprocket/kartrocket/sr/kr):</span>

                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Order Webhook URL (POST)</label>
                                        <div class="d-flex align-items-center gap-2">
                                            <code class="bg-white px-2 py-1 rounded border w-100 font-monospace small" id="fc-webhook-url">{{ $fcWebhookUrl }}</code>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('fc-webhook-url').textContent); if(window.vrToast) window.vrToast('Copied Webhook URL!');" title="Copy Webhook URL"><i class="bi bi-clipboard"></i></button>
                                        </div>
                                    </div>

                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold mb-1">Abandon Cart / Drop-off Reason Webhook URL (POST)</label>
                                        <div class="d-flex align-items-center gap-2">
                                            <code class="bg-white px-2 py-1 rounded border w-100 font-monospace small" id="fc-abandon-webhook-url">{{ $fcAbandonWebhookUrl }}</code>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('fc-abandon-webhook-url').textContent); if(window.vrToast) window.vrToast('Copied Abandon Cart Webhook URL!');" title="Copy Abandon Cart Webhook URL"><i class="bi bi-clipboard"></i></button>
                                        </div>
                                        <small class="text-muted d-block mt-1" style="font-size:0.71rem;">In Shiprocket/Fastrr Dashboard &rarr; Settings &rarr; Webhooks &rarr; Add Webhook &rarr; select <strong>Abandon Cart</strong> to capture customer exit feedback &amp; drop-off reasons in <a href="{{ route('admin.orders.dropoffs.index') }}">Checkout Drop-offs</a>.</small>
                                    </div>

                                    <div class="row g-2">
                                        <div class="col-12 col-md-4">
                                            <label class="form-label small fw-semibold mb-1">Catalog Products API (GET)</label>
                                            <div class="d-flex align-items-center gap-1">
                                                <code class="bg-white px-2 py-1 rounded border w-100 font-monospace" style="font-size:0.72rem;" id="fc-products-url">{{ $fcProductsUrl }}</code>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('fc-products-url').textContent)" title="Copy"><i class="bi bi-clipboard"></i></button>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="form-label small fw-semibold mb-1">Catalog Collections API (GET)</label>
                                            <div class="d-flex align-items-center gap-1">
                                                <code class="bg-white px-2 py-1 rounded border w-100 font-monospace" style="font-size:0.72rem;" id="fc-collections-url">{{ $fcCollectionsUrl }}</code>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('fc-collections-url').textContent)" title="Copy"><i class="bi bi-clipboard"></i></button>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="form-label small fw-semibold mb-1">Collection Products API (GET)</label>
                                            <div class="d-flex align-items-center gap-1">
                                                <code class="bg-white px-2 py-1 rounded border w-100 font-monospace" style="font-size:0.72rem;" id="fc-coll-prod-url">{{ $fcCollectionProductsUrl }}</code>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('fc-coll-prod-url').textContent)" title="Copy"><i class="bi bi-clipboard"></i></button>
                                            </div>
                                        </div>
                                    </div>

                                    <small class="text-muted d-block mt-2" style="font-size:0.72rem; line-height:1.35;">
                                        When enabled, every product card displays a <strong>Buy Now</strong> fast checkout button alongside <strong>Add to Cart</strong>, and completed orders automatically sync inventory, invoices, customer notifications, and <strong>Delhivery One</strong> dispatch.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Pane 4: Delhivery One Logistics --}}
        <div class="tab-pane fade" id="pane-delhivery" role="tabpanel">
            @if (isset($settingsGrouped['delhivery']))
                @php
                    $dlvSettings = $settingsGrouped['delhivery']->keyBy('key');
                    $dlvUpto500Keys = ['delhivery_pkg_upto_500_length', 'delhivery_pkg_upto_500_width', 'delhivery_pkg_upto_500_height'];
                    $dlvAbove500Keys = ['delhivery_pkg_above_500_length', 'delhivery_pkg_above_500_width', 'delhivery_pkg_above_500_height'];
                    $dlvPkgKeys = array_merge($dlvUpto500Keys, $dlvAbove500Keys);
                    $dlvGeneralSettings = $settingsGrouped['delhivery']->reject(fn ($s) => in_array($s->key, $dlvPkgKeys, true));
                @endphp
                <div class="card table-card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center py-2.5">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-truck text-muted"></i>
                            <span>Delhivery One Direct Dispatch &amp; Tracking Integration</span>
                        </div>
                        <button type="button" class="btn btn-xs btn-outline-success btn-sm py-0.5 px-2" onclick="testDelhivery(this)">
                            <i class="bi bi-wifi me-1"></i>Test Connection
                        </button>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            @foreach ($dlvGeneralSettings as $setting)
                                <div class="{{ $setting->type === 'boolean' ? 'col-12 col-md-6' : 'col-12 col-md-4' }}">
                                    @php $renderSettingField($setting); @endphp
                                </div>
                            @endforeach

                            <div class="col-12 mt-3">
                                @php
                                    $whToken = (string) (secret_setting('delhivery_webhook_secret', '') ?: secret_setting('delhivery_api_token', ''));
                                    $whDisplayUrl = url('/delhivery/webhook') . ($whToken !== '' ? '?token=' . urlencode($whToken) : '');
                                @endphp
                                <div class="alert alert-light border small mb-0 p-3 rounded-3">
                                    <div class="fw-semibold mb-1 text-dark"><i class="bi bi-broadcast me-1 text-primary"></i>Delhivery One Push Webhook Callback</div>
                                    <span class="text-muted" style="font-size:0.75rem;">Configure this URL in your Delhivery One dashboard under Settings &rarr; Webhook / Push API:</span>
                                    <div class="d-flex align-items-center gap-2 mt-1.5">
                                        <code class="bg-white px-2 py-1 rounded border w-100 font-monospace small" id="delhivery-webhook-url">{{ $whDisplayUrl }}</code>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('delhivery-webhook-url').textContent)" title="Copy Webhook URL"><i class="bi bi-clipboard"></i></button>
                                    </div>
                                    <small class="text-muted d-block mt-1.5" style="font-size:0.72rem; line-height:1.3;">
                                        Make sure your <strong>Pickup Warehouse Name</strong> matches your Delhivery One registered pickup location character-for-character (case-sensitive). Supports authentication via <code>?token=</code> query parameter, <code>Authorization: Bearer/Token</code>, or <code>x-delhivery-token</code> header.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Delhivery Package Dimensions by Weight Slab --}}
                <div class="card table-card">
                    <div class="card-header d-flex justify-content-between align-items-center py-2.5">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-box-seam text-primary"></i>
                            <span>Package Dimensions (By Order Weight)</span>
                        </div>
                        <span class="badge bg-light text-muted border">No Automatic Weight or Dimensions</span>
                    </div>
                    <div class="card-body p-3">
                        <p class="text-muted small mb-3">
                            Order weight is summed strictly from each product&rsquo;s weight (in grams). Delhivery package dimensions are applied strictly from the slab below based on total order weight.
                        </p>
                        <div class="row g-3">
                            <div class="col-12 col-lg-6">
                                <div class="border rounded-3 p-3 bg-light-subtle h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                                        <span class="fw-semibold small text-dark"><i class="bi bi-box me-1 text-success"></i>Package Up to 500gm</span>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:0.70rem;">Weight &le; 500 gm</span>
                                    </div>
                                    <div class="row g-2">
                                        @foreach ($dlvUpto500Keys as $pkgKey)
                                            @if (isset($dlvSettings[$pkgKey]))
                                                <div class="col-12 col-sm-4">
                                                    @php $renderSettingField($dlvSettings[$pkgKey]); @endphp
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-lg-6">
                                <div class="border rounded-3 p-3 bg-light-subtle h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                                        <span class="fw-semibold small text-dark"><i class="bi bi-boxes me-1 text-primary"></i>Package Above 500gm</span>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:0.70rem;">Weight &gt; 500 gm</span>
                                    </div>
                                    <div class="row g-2">
                                        @foreach ($dlvAbove500Keys as $pkgKey)
                                            @if (isset($dlvSettings[$pkgKey]))
                                                <div class="col-12 col-sm-4">
                                                    @php $renderSettingField($dlvSettings[$pkgKey]); @endphp
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Pane 5: WhatsApp Meta API --}}
        <div class="tab-pane fade" id="pane-whatsapp" role="tabpanel">
            @if (isset($settingsGrouped['whatsapp']))
                @php
                    $waSettings = $settingsGrouped['whatsapp']->keyBy('key');
                    $credKeys = ['whatsapp_phone_number_id', 'whatsapp_waba_id', 'whatsapp_access_token'];
                    $autoReplyKeys = [
                        'whatsapp_bot_auto_reply_enabled',
                        'whatsapp_auto_welcome_enabled',
                        'whatsapp_welcome_template_name',
                        'whatsapp_away_message_enabled',
                        'whatsapp_away_message_text',
                    ];
                    $timingKeys = [
                        'whatsapp_away_timing_mode',
                        'whatsapp_business_hours_start',
                        'whatsapp_business_hours_end',
                        'whatsapp_business_days',
                        'whatsapp_timezone',
                    ];
                    $commerceKeys = [
                        'whatsapp_otp_enabled',
                        'whatsapp_template_name',
                        'whatsapp_orders_enabled',
                        'whatsapp_order_template_name',
                        'whatsapp_template_cod_enabled',
                        'whatsapp_template_cod_confirmation',
                        'whatsapp_delivery_eta_days',
                        'whatsapp_shipping_notifications_enabled',
                        'whatsapp_dispatch_template_name',
                        'whatsapp_out_for_delivery_template_name',
                        'whatsapp_delivered_template_name',
                        'whatsapp_recovery_enabled',
                        'whatsapp_recovery_template_name',
                        'whatsapp_recovery_delay_hours',
                    ];
                    $handledKeys = array_merge($credKeys, $autoReplyKeys, $timingKeys, $commerceKeys);
                @endphp

                {{-- Card 1: Credentials & Connectivity --}}
                <div class="card table-card mb-3">
                    <div class="card-header d-flex align-items-center justify-content-between py-2.5">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-shield-lock text-success"></i>
                            <span class="fw-semibold">1. Meta Cloud API Credentials &amp; Connection</span>
                        </div>
                        <a href="{{ route('admin.whatsapp.profile') }}" class="btn btn-xs btn-outline-success btn-sm py-0.5 px-2 text-decoration-none">
                            <i class="bi bi-activity me-1"></i>Check Connection Health
                        </a>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            @foreach ($credKeys as $k)
                                @if (isset($waSettings[$k]))
                                    <div class="col-12 col-md-4">
                                        @php $renderSettingField($waSettings[$k]); @endphp
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Card 2: Auto-Replies, Bot & Away Message Gating --}}
                <div class="card table-card mb-3 border-success-subtle shadow-sm">
                    <div class="card-header bg-success-subtle text-success-emphasis d-flex align-items-center justify-content-between py-2.5">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-robot fs-5"></i>
                            <span class="fw-bold">2. Chatbot Auto-Replies, Welcome Message &amp; Away Responder</span>
                        </div>
                        <span class="badge bg-success text-white px-2.5 py-1">Admin Controlled Safeguards</span>
                    </div>
                    <div class="card-body p-3">
                        <div class="alert alert-light border small py-2 px-3 mb-3 rounded-3 text-muted">
                            <i class="bi bi-info-circle-fill text-success me-1"></i>
                            To prevent sending unwanted messages to customers, automated replies only send when their individual switch below is turned <strong>ON</strong>.
                        </div>
                        <div class="row g-3">
                            @foreach ($autoReplyKeys as $k)
                                @if (isset($waSettings[$k]))
                                    <div class="{{ $waSettings[$k]->type === 'boolean' ? 'col-12 col-md-6' : ($waSettings[$k]->type === 'textarea' ? 'col-12' : 'col-12 col-md-6') }}">
                                        @php $renderSettingField($waSettings[$k]); @endphp
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Card 3: Away Timings & Business Hours --}}
                <div class="card table-card mb-3">
                    <div class="card-header d-flex align-items-center gap-2 py-2.5">
                        <i class="bi bi-clock-history text-primary"></i>
                        <span class="fw-semibold">3. Away Timings &amp; Business Hours Schedule</span>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            @foreach ($timingKeys as $k)
                                @if (isset($waSettings[$k]))
                                    <div class="col-12 col-md-4">
                                        @php $renderSettingField($waSettings[$k]); @endphp
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Card 4: Automated E-Commerce Notifications --}}
                <div class="card table-card mb-3">
                    <div class="card-header d-flex align-items-center gap-2 py-2.5">
                        <i class="bi bi-bag-check text-secondary"></i>
                        <span class="fw-semibold">4. Automated E-Commerce Customer Journeys (OTP, Orders &amp; Tracking)</span>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            @foreach ($commerceKeys as $k)
                                @if (isset($waSettings[$k]))
                                    <div class="{{ $waSettings[$k]->type === 'boolean' ? 'col-12 col-md-6' : 'col-12 col-md-4' }}">
                                        @php $renderSettingField($waSettings[$k]); @endphp
                                    </div>
                                @endif
                            @endforeach

                            @foreach ($waSettings as $key => $setting)
                                @if (!in_array($key, $handledKeys, true))
                                    <div class="{{ $setting->type === 'boolean' ? 'col-12 col-md-6' : 'col-12 col-md-4' }}">
                                        @php $renderSettingField($setting); @endphp
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Pane 6: Other Dynamic Groups (if any) --}}
        @if ($otherGroups->isNotEmpty())
            <div class="tab-pane fade" id="pane-other" role="tabpanel">
                @foreach ($otherGroups as $grp)
                    <div class="card table-card mb-3">
                        <div class="card-header fw-bold">{{ ucfirst($grp) }} Settings</div>
                        <div class="card-body p-3">
                            <div class="row g-3">
                                @foreach ($settingsGrouped[$grp] as $setting)
                                    <div class="col-12 col-md-6">
                                        @php $renderSettingField($setting); @endphp
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    </div>

    {{-- Bottom Save Bar --}}
    <div class="card p-3 border-0 bg-transparent text-end mt-2">
        <button type="submit" class="btn btn-primary d-inline-flex align-items-center gap-1.5 shadow-sm px-4">
            <i class="bi bi-check2"></i><span>Save All Settings</span>
        </button>
    </div>
</form>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce }}">
function testDelhivery(btn) {
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Testing…';

    const tokenInput = document.querySelector('input[name="delhivery_api_token"]');
    const envSelect = document.querySelector('select[name="delhivery_environment"]');

    let url = '{{ route('admin.delhivery.ping') }}';
    const params = new URLSearchParams();
    if (tokenInput && tokenInput.value.trim()) {
        params.append('api_token', tokenInput.value.trim());
    }
    if (envSelect && envSelect.value) {
        params.append('environment', envSelect.value);
    }
    if (params.toString()) {
        url += '?' + params.toString();
    }

    fetch(url, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.result === '1' || data.success) {
            btn.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i>Connected!';
            btn.classList.replace('btn-outline-success', 'btn-success');
            if (typeof showToast === 'function') {
                showToast(data.message || 'Connected to Delhivery One successfully!', 'success');
            }
        } else {
            const msg = data.message || 'Connection failed';
            btn.innerHTML = '<i class="bi bi-x-circle-fill text-danger me-1"></i>Failed';
            btn.classList.replace('btn-outline-success', 'btn-outline-danger');
            if (typeof vrAlert === 'function') {
                vrAlert(msg, { title: 'Delhivery One Connection Failed', type: 'danger' });
            } else {
                alert('Delhivery One Connection Failed:\n\n' + msg);
            }
        }
        setTimeout(() => {
            btn.innerHTML = orig;
            btn.disabled = false;
            btn.className = btn.className.replace('btn-outline-danger','btn-outline-success').replace('btn-success','btn-outline-success');
        }, 3500);
    })
    .catch(err => {
        btn.innerHTML = '<i class="bi bi-x-circle-fill text-danger me-1"></i>Network Error';
        if (typeof showToast === 'function') {
            showToast('Network error while testing Delhivery One connection: ' + err.message, 'error');
        }
        setTimeout(() => {
            btn.innerHTML = orig;
            btn.disabled = false;
        }, 3500);
    });
}

function testFastCheckout(btn) {
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Testing…';

    const keyInput = document.querySelector('input[name="fast_checkout_api_key"]');
    const secretInput = document.querySelector('input[name="fast_checkout_api_secret"]');
    const envSelect = document.querySelector('select[name="fast_checkout_environment"]');

    let url = '{{ route('admin.fast-checkout.ping') }}';
    const params = new URLSearchParams();
    if (keyInput && keyInput.value.trim()) params.append('api_key', keyInput.value.trim());
    if (secretInput && secretInput.value.trim()) params.append('api_secret', secretInput.value.trim());
    if (envSelect && envSelect.value) params.append('environment', envSelect.value);
    if (params.toString()) url += '?' + params.toString();

    fetch(url, {
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            btn.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i>Connected!';
            btn.classList.replace('btn-outline-success', 'btn-success');
            if (typeof showToast === 'function') showToast(data.message, 'success');
        } else {
            const msg = data.message || 'Connection failed';
            btn.innerHTML = '<i class="bi bi-x-circle-fill text-danger me-1"></i>Failed';
            btn.classList.replace('btn-outline-success', 'btn-outline-danger');
            if (typeof vrAlert === 'function') vrAlert(msg, { title: 'Fast Checkout Connection Failed', type: 'danger' });
            else alert('Fast Checkout Connection Failed:\n\n' + msg);
        }
        setTimeout(() => {
            btn.innerHTML = orig;
            btn.disabled = false;
            btn.className = btn.className.replace('btn-outline-danger','btn-outline-success').replace('btn-success','btn-outline-success');
        }, 3500);
    })
    .catch(err => {
        btn.innerHTML = '<i class="bi bi-x-circle-fill text-danger me-1"></i>Network Error';
        if (typeof showToast === 'function') showToast('Network error: ' + err.message, 'error');
        setTimeout(() => { btn.innerHTML = orig; btn.disabled = false; }, 3500);
    });
}

function syncFastCheckoutCatalog(btn) {
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Syncing…';

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    fetch('{{ route('admin.fast-checkout.sync-catalog') }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrf,
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        }
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            btn.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i>Synced!';
            if (typeof showToast === 'function') showToast(data.message, 'success');
        } else {
            btn.innerHTML = '<i class="bi bi-x-circle-fill text-danger me-1"></i>Sync Failed';
            if (typeof vrAlert === 'function') vrAlert(data.message || 'Catalog sync failed', { title: 'Catalog Sync Failed', type: 'danger' });
            else alert(data.message || 'Catalog sync failed');
        }
        setTimeout(() => { btn.innerHTML = orig; btn.disabled = false; }, 3500);
    })
    .catch(err => {
        btn.innerHTML = '<i class="bi bi-x-circle-fill text-danger me-1"></i>Error';
        if (typeof showToast === 'function') showToast('Sync error: ' + err.message, 'error');
        setTimeout(() => { btn.innerHTML = orig; btn.disabled = false; }, 3500);
    });
}
</script>
@endpush