@php
    $shareUrl = url()->current();
    $shareTitle = (string) $product->name;
    $shareText = $shareTitle.' — '.store_name();
    $enc = fn (string $value) => rawurlencode($value);

    $shareLinks = [
        [
            'key' => 'whatsapp',
            'icon' => 'bi-whatsapp',
            'short' => 'WhatsApp',
            'label' => 'Share on WhatsApp',
            'href' => 'https://wa.me/?text='.$enc($shareText.' '.$shareUrl),
        ],
        [
            'key' => 'facebook',
            'icon' => 'bi-facebook',
            'short' => 'Facebook',
            'label' => 'Share on Facebook',
            'href' => 'https://www.facebook.com/sharer/sharer.php?u='.$enc($shareUrl),
        ],
        [
            'key' => 'x',
            'icon' => 'bi-twitter-x',
            'short' => 'X',
            'label' => 'Share on X',
            'href' => 'https://twitter.com/intent/tweet?url='.$enc($shareUrl).'&text='.$enc($shareText),
        ],
        [
            'key' => 'linkedin',
            'icon' => 'bi-linkedin',
            'short' => 'LinkedIn',
            'label' => 'Share on LinkedIn',
            'href' => 'https://www.linkedin.com/sharing/share-offsite/?url='.$enc($shareUrl),
        ],
        [
            'key' => 'telegram',
            'icon' => 'bi-telegram',
            'short' => 'Telegram',
            'label' => 'Share on Telegram',
            'href' => 'https://t.me/share/url?url='.$enc($shareUrl).'&text='.$enc($shareText),
        ],
        [
            'key' => 'pinterest',
            'icon' => 'bi-pinterest',
            'short' => 'Pinterest',
            'label' => 'Save on Pinterest',
            'href' => 'https://pinterest.com/pin/create/button/?url='.$enc($shareUrl).'&description='.$enc($shareText),
        ],
        [
            'key' => 'email',
            'icon' => 'bi-envelope-fill',
            'short' => 'Email',
            'label' => 'Share by email',
            'href' => 'mailto:?subject='.$enc($shareText).'&body='.$enc($shareUrl),
        ],
        [
            'key' => 'instagram',
            'icon' => 'bi-instagram',
            'short' => 'Instagram',
            'label' => 'Open in Instagram (copies the link)',
            'href' => 'https://www.instagram.com/',
            'app' => true,
        ],
        [
            'key' => 'threads',
            'icon' => 'bi-threads',
            'short' => 'Threads',
            'label' => 'Open in Threads (copies the link)',
            'href' => 'https://www.threads.net/',
            'app' => true,
        ],
        [
            'key' => 'messenger',
            'icon' => 'bi-messenger',
            'short' => 'Messenger',
            'label' => 'Open in Messenger (copies the link)',
            'href' => 'https://www.messenger.com/',
            'app' => true,
        ],
    ];
@endphp

<div class="vr-share"
     id="vrProductShare"
     data-share-url="{{ $shareUrl }}"
     data-share-title="{{ $shareTitle }}"
     data-share-text="{{ $shareText }}">
    <button type="button"
            class="vr-share-btn vr-share-trigger"
            data-bs-toggle="modal"
            data-bs-target="#vrShareModal"
            aria-label="Share {{ $shareTitle }}"
            title="Share">
        <i class="bi bi-share" aria-hidden="true"></i>
    </button>

    <div class="modal fade vr-share-modal"
         id="vrShareModal"
         tabindex="-1"
         role="dialog"
         aria-modal="true"
         aria-labelledby="vrShareModalTitle">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h6 mb-0" id="vrShareModalTitle">Share this product</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="vr-share-grid">
                        @foreach ($shareLinks as $link)
                            <a class="vr-share-tile"
                               href="{{ $link['href'] }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               aria-label="{{ $link['label'] }}"
                               title="{{ $link['label'] }}"
                               data-share-network="{{ $link['key'] }}"
                               @if (! empty($link['app'])) data-share-app @endif
                               @if (! empty($link['app'])) data-share-href="{{ $link['href'] }}" @endif>
                                <span class="vr-share-tile-icon"><i class="bi {{ $link['icon'] }}" aria-hidden="true"></i></span>
                                <span class="vr-share-tile-label">{{ $link['short'] }}</span>
                            </a>
                        @endforeach

                        <button type="button"
                                class="vr-share-tile"
                                data-share-copy
                                aria-label="Copy product link"
                                title="Copy product link">
                            <span class="vr-share-tile-icon"><i class="bi bi-link-45deg" aria-hidden="true"></i></span>
                            <span class="vr-share-tile-label">Copy link</span>
                        </button>

                        <button type="button"
                                class="vr-share-tile"
                                data-share-native
                                hidden
                                aria-label="Share product"
                                title="Share product">
                            <span class="vr-share-tile-icon"><i class="bi bi-share" aria-hidden="true"></i></span>
                            <span class="vr-share-tile-label">More</span>
                        </button>
                    </div>

                    <p class="vr-share-status" data-share-status role="status" aria-live="polite"></p>
                </div>
            </div>
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script nonce="{{ $cspNonce }}">
            (function () {
                var root = document.getElementById('vrProductShare');
                var modal = document.getElementById('vrShareModal');

                if (!root || !modal) {
                    return;
                }

                // Escape parent stacking contexts (e.g. z-index: 2 wrapper on PDP)
                // so the modal sits above Bootstrap's body-level backdrop and stays clickable.
                if (modal.parentNode !== document.body) {
                    document.body.appendChild(modal);
                }

                var shareUrl = root.getAttribute('data-share-url') || window.location.href;
                var shareTitle = root.getAttribute('data-share-title') || document.title;
                var shareText = root.getAttribute('data-share-text') || shareTitle;
                var statusEl = modal.querySelector('[data-share-status]');
                var nativeBtn = modal.querySelector('[data-share-native]');
                var resetTimer = null;

                function announce(message) {
                    if (statusEl) {
                        statusEl.textContent = message;
                    }

                    window.clearTimeout(resetTimer);
                    resetTimer = window.setTimeout(function () {
                        if (statusEl) {
                            statusEl.textContent = '';
                        }
                    }, 2200);
                }

                function flashCopied(btn) {
                    if (!btn) {
                        return;
                    }

                    var icon = btn.querySelector('i');
                    var original = icon ? icon.className : '';

                    if (icon) {
                        icon.className = 'bi bi-check-lg';
                    }

                    btn.classList.add('is-copied');

                    window.setTimeout(function () {
                        if (icon) {
                            icon.className = original;
                        }

                        btn.classList.remove('is-copied');
                    }, 2200);
                }

                function legacyCopy(value) {
                    var area = document.createElement('textarea');

                    area.value = value;
                    area.setAttribute('readonly', 'readonly');
                    area.style.position = 'fixed';
                    area.style.top = '-1000px';
                    area.style.opacity = '0';
                    document.body.appendChild(area);
                    area.select();

                    var copied = false;

                    try {
                        copied = document.execCommand('copy');
                    } catch (e) {
                        copied = false;
                    }

                    document.body.removeChild(area);

                    return copied;
                }

                function confirmCopy(btn) {
                    announce('Link copied');
                    flashCopied(btn);
                }

                function copyLink(btn) {
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(shareUrl).then(function () {
                            confirmCopy(btn);
                        }, function () {
                            if (legacyCopy(shareUrl)) {
                                confirmCopy(btn);
                            } else {
                                announce('Could not copy — long-press the address bar instead.');
                            }
                        });

                        return;
                    }

                    if (legacyCopy(shareUrl)) {
                        confirmCopy(btn);
                    } else {
                        announce('Could not copy — long-press the address bar instead.');
                    }
                }

                modal.addEventListener('click', function (event) {
                    var btn = event.target.closest ? event.target.closest('.vr-share-tile') : null;

                    if (!btn) {
                        return;
                    }

                    if (btn.hasAttribute('data-share-app')) {
                        event.preventDefault();
                        window.open(btn.getAttribute('data-share-href'), '_blank', 'noopener');
                        copyLink(btn);

                        return;
                    }

                    if (btn.hasAttribute('data-share-copy')) {
                        event.preventDefault();
                        copyLink(btn);

                        return;
                    }

                    if (btn.hasAttribute('data-share-native')) {
                        event.preventDefault();

                        if (navigator.share) {
                            navigator.share({ title: shareTitle, text: shareText, url: shareUrl }).catch(function () {});
                        } else {
                            copyLink(btn);
                        }
                    }
                });

                if (nativeBtn && navigator.share) {
                    nativeBtn.removeAttribute('hidden');
                }
            })();
        </script>
    @endpush
@endonce
