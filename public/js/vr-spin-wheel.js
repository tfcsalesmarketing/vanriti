(function () {
    'use strict';

    var DEFAULT_PALETTE = ['#f7be2b', '#4ca647', '#915bbd', '#248fd6', '#ee5e57', '#f08a24'];
    var DEFAULT_SLICES = [
        { id: 0, title: '15% OFF', subtitle: 'On Your Order', color: '#f7be2b', image: null },
        { id: 0, title: 'FREE SHIPPING', subtitle: 'On All Orders', color: '#4ca647', image: null },
        { id: 0, title: '₹50 OFF', subtitle: 'Orders Above ₹499', color: '#915bbd', image: null },
        { id: 0, title: '10% OFF', subtitle: 'On Your Order', color: '#248fd6', image: null },
        { id: 0, title: '5% OFF', subtitle: 'On Your Order', color: '#ee5e57', image: null }
    ];

    var uidSeq = 0;

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function truncate(str, max) {
        var s = String(str || '').trim();
        return s.length > max ? s.slice(0, max - 1) + '…' : s;
    }

    function hexToRgb(col) {
        var s = String(col || '').trim();
        var m = s.match(/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/);
        if (m) {
            var h = m[1];
            if (h.length === 3) h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2];
            return [parseInt(h.slice(0, 2), 16), parseInt(h.slice(2, 4), 16), parseInt(h.slice(4, 6), 16)];
        }
        var rm = s.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i);
        if (rm) return [parseInt(rm[1], 10), parseInt(rm[2], 10), parseInt(rm[3], 10)];
        return null;
    }

    function isLightColor(rawColor) {
        var stops = String(rawColor || '').match(/#[0-9a-fA-F]{3,8}|rgba?\([^)]+\)/g);
        if (!stops || !stops.length) return false;
        var sum = 0, count = 0;
        stops.forEach(function (st) {
            var rgb = hexToRgb(st);
            if (!rgb) return;
            sum += (0.299 * rgb[0] + 0.587 * rgb[1] + 0.114 * rgb[2]);
            count++;
        });
        return count > 0 && (sum / count) > 168;
    }

    function polar(cx, cy, r, deg) {
        var rad = (deg - 90) * Math.PI / 180;
        return { x: cx + r * Math.cos(rad), y: cy + r * Math.sin(rad) };
    }

    function wedgePath(cx, cy, r, startDeg, endDeg) {
        if (endDeg - startDeg >= 359.9) {
            return 'M ' + cx + ' ' + (cy - r) + ' A ' + r + ' ' + r + ' 0 1 1 ' + cx + ' ' + (cy + r) + ' A ' + r + ' ' + r + ' 0 1 1 ' + cx + ' ' + (cy - r) + ' Z';
        }
        var s = polar(cx, cy, r, startDeg);
        var e = polar(cx, cy, r, endDeg);
        var largeArc = (endDeg - startDeg) > 180 ? 1 : 0;
        return 'M ' + cx + ' ' + cy + ' L ' + s.x.toFixed(2) + ' ' + s.y.toFixed(2) + ' A ' + r + ' ' + r + ' 0 ' + largeArc + ' 1 ' + e.x.toFixed(2) + ' ' + e.y.toFixed(2) + ' Z';
    }

    function wrapTitle(title, maxLineChars) {
        var words = String(title || '').trim().split(/\s+/);
        if (words.length <= 1 || title.length <= maxLineChars) {
            return [truncate(title, maxLineChars + 2)];
        }
        var line1 = '', line2 = '';
        words.forEach(function (w) {
            if (!line1 || (line1 + ' ' + w).length <= maxLineChars) {
                line1 = line1 ? (line1 + ' ' + w) : w;
            } else {
                line2 = line2 ? (line2 + ' ' + w) : w;
            }
        });
        return line2 ? [truncate(line1, maxLineChars + 2), truncate(line2, maxLineChars + 2)] : [truncate(line1, maxLineChars + 2)];
    }

    function injectBaseStyles() {
        if (document.getElementById('vrSpinWheelStyles')) return;
        var st = document.createElement('style');
        st.id = 'vrSpinWheelStyles';
        st.textContent =
            '.vr-sw-root{position:relative;width:100%;max-width:min(520px,86vw);aspect-ratio:1/1;margin:0 auto;user-select:none;}' +
            '.vr-sw-svg{width:100%;height:100%;display:block;overflow:visible;filter:drop-shadow(0 12px 22px rgba(20,51,25,.28));}' +
            '.vr-sw-rotor{transform-origin:180px 180px;transition:transform 3.2s cubic-bezier(.16,.68,.12,.99);}' +
            '.vr-sw-pointer{position:absolute;top:-2%;left:50%;transform:translateX(-50%);width:11%;height:auto;z-index:6;pointer-events:none;filter:drop-shadow(0 3px 4px rgba(0,0,0,.35));}' +
            '.vr-sw-btn{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:28.5%;height:28.5%;border-radius:50%;border:0;padding:0;cursor:pointer;z-index:7;' +
            'background:radial-gradient(circle at 35% 28%,#2b5e32 0%,#143319 68%,#0d2210 100%);' +
            'box-shadow:0 0 0 3.5px #e8c76f,0 0 0 5.5px #a67a22,0 6px 14px rgba(0,0,0,.45),inset 0 2px 6px rgba(255,255,255,.18);' +
            'color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1px;transition:transform .16s ease,box-shadow .16s ease;}' +
            '.vr-sw-btn:hover:not(:disabled){transform:translate(-50%,-50%) scale(1.06);box-shadow:0 0 0 3.5px #f7e2a3,0 0 0 5.5px #b88a28,0 8px 18px rgba(0,0,0,.5);}' +
            '.vr-sw-btn:active:not(:disabled){transform:translate(-50%,-50%) scale(.96);}' +
            '.vr-sw-btn:disabled{opacity:.9;cursor:default;}' +
            '.vr-sw-btn-lbl{font-weight:800;font-size:clamp(14px,3.6vw,22px);line-height:1.05;letter-spacing:.6px;text-transform:uppercase;}' +
            '.vr-sw-btn-ico{width:clamp(18px,4.5vw,28px);height:clamp(18px,4.5vw,28px);margin-top:4px;transition:transform .6s ease;}' +
            '.vr-sw-btn.is-spinning .vr-sw-btn-ico{animation:vrSwIcoSpin .9s linear infinite;}' +
            '@keyframes vrSwIcoSpin{from{transform:rotate(0deg)}to{transform:rotate(360deg)}}';
        document.head.appendChild(st);
    }

    /**
     * Render a Spin & Win wheel into `container`.
     * @param {HTMLElement} container
     * @param {Array<{id:number,title:string,subtitle?:string,color?:string,image?:string}>} rawSlices
     * @param {{onSpin?: function(api): void}} opts
     */
    window.vrRenderSpinWheel = function (container, rawSlices, opts) {
        if (!container) return null;
        injectBaseStyles();
        opts = opts || {};

        var uid = 'vrsw_' + (++uidSeq);
        var slices = (rawSlices && rawSlices.length) ? rawSlices : DEFAULT_SLICES;
        var n = slices.length;
        var step = 360 / n;
        var R = 156;
        var cx = 180, cy = 180;

        var badgeR = n >= 7 ? 15 : (n >= 6 ? 17 : 20);
        var contentDist = n >= 7 ? 105 : 102;
        var titleFont = n >= 7 ? 10 : (n >= 6 ? 11.5 : 13.5);
        var subFont = n >= 7 ? 7.5 : (n >= 6 ? 8.2 : 9.2);
        var maxChars = n >= 7 ? 8 : (n >= 6 ? 9 : 11);

        var defs = [
            '<linearGradient id="' + uid + '_goldRim" x1="0" y1="0" x2="1" y2="1">' +
            '<stop offset="0%" stop-color="#f7e3a1"/><stop offset="30%" stop-color="#c9952c"/>' +
            '<stop offset="55%" stop-color="#faecbe"/><stop offset="82%" stop-color="#b58321"/><stop offset="100%" stop-color="#f0d27a"/>' +
            '</linearGradient>',
            '<linearGradient id="' + uid + '_ptr" x1="0" y1="0" x2="1" y2="1">' +
            '<stop offset="0%" stop-color="#fff0b8"/><stop offset="45%" stop-color="#dfb14b"/><stop offset="100%" stop-color="#a87619"/>' +
            '</linearGradient>',
            '<clipPath id="' + uid + '_innerClip"><circle cx="' + cx + '" cy="' + cy + '" r="' + R + '"/></clipPath>',
            '<filter id="' + uid + '_bShadow" x="-30%" y="-30%" width="160%" height="160%"><feDropShadow dx="0" dy="2" stdDeviation="2" flood-opacity="0.22"/></filter>'
        ];

        var wedges = [];
        var dividers = [];
        var labels = [];

        slices.forEach(function (s, i) {
            var startDeg = i * step - step / 2;
            var endDeg = startDeg + step;
            var midDeg = i * step;
            var rawColor = String(s.color || DEFAULT_PALETTE[i % DEFAULT_PALETTE.length]).trim();
            var stops = rawColor.match(/#[0-9a-fA-F]{3,8}|rgba?\([^)]+\)/g);
            var fillAttr;

            if (rawColor.toLowerCase().indexOf('gradient') !== -1 && stops && stops.length >= 2) {
                var gid = uid + '_sg' + i;
                var p1 = polar(cx, cy, R, midDeg);
                defs.push(
                    '<linearGradient id="' + gid + '" x1="' + cx + '" y1="' + cy + '" x2="' + p1.x.toFixed(1) + '" y2="' + p1.y.toFixed(1) + '" gradientUnits="userSpaceOnUse">' +
                    stops.map(function (c, si) {
                        return '<stop offset="' + Math.round((si / (stops.length - 1)) * 100) + '%" stop-color="' + esc(c) + '"/>';
                    }).join('') +
                    '</linearGradient>'
                );
                fillAttr = 'url(#' + gid + ')';
            } else {
                fillAttr = esc((stops && stops[0]) ? stops[0] : DEFAULT_PALETTE[i % DEFAULT_PALETTE.length]);
            }

            wedges.push('<path d="' + wedgePath(cx, cy, R, startDeg, endDeg) + '" fill="' + fillAttr + '"/>');

            var edgePt = polar(cx, cy, R, startDeg);
            dividers.push('<line x1="' + cx + '" y1="' + cy + '" x2="' + edgePt.x.toFixed(2) + '" y2="' + edgePt.y.toFixed(2) + '" stroke="#ffffff" stroke-width="2.6"/>');

            var light = isLightColor(rawColor);
            var textColor = light ? '#143319' : '#ffffff';
            var subColor = light ? 'rgba(20,51,25,0.82)' : 'rgba(255,255,255,0.88)';
            var anchor = polar(cx, cy, contentDist, midDeg);

            var badgeCid = uid + '_bc' + i;
            var iconInner;
            if (s.image) {
                defs.push('<clipPath id="' + badgeCid + '"><circle cx="0" cy="' + (-18) + '" r="' + (badgeR - 2.5) + '"/></clipPath>');
                iconInner = '<image href="' + esc(s.image) + '" x="' + (-(badgeR - 2.5)) + '" y="' + (-18 - (badgeR - 2.5)) + '" width="' + ((badgeR - 2.5) * 2) + '" height="' + ((badgeR - 2.5) * 2) + '" preserveAspectRatio="xMidYMid slice" clip-path="url(#' + badgeCid + ')"/>';
            } else {
                iconInner = '<text x="0" y="' + (-13) + '" text-anchor="middle" font-size="' + (badgeR * 0.95) + '" dominant-baseline="middle">🎁</text>';
            }

            var lines = wrapTitle(s.title || 'Reward', maxChars);
            var textYStart = (lines.length === 2) ? 14 : 18;
            var titleSvg = lines.map(function (ln, li) {
                return '<text x="0" y="' + (textYStart + li * (titleFont + 1)) + '" text-anchor="middle" font-family="Plus Jakarta Sans,Inter,system-ui,sans-serif" font-weight="800" font-size="' + titleFont + '" fill="' + textColor + '">' + esc(ln) + '</text>';
            }).join('');

            var subText = truncate(s.subtitle || '', maxChars + 6);
            var subY = textYStart + lines.length * (titleFont + 1) - 1;
            var subSvg = subText
                ? '<text x="0" y="' + subY + '" text-anchor="middle" font-family="Plus Jakarta Sans,Inter,system-ui,sans-serif" font-weight="500" font-size="' + subFont + '" fill="' + subColor + '">' + esc(subText) + '</text>'
                : '';

            labels.push(
                '<g transform="translate(' + anchor.x.toFixed(2) + ',' + anchor.y.toFixed(2) + ')">' +
                '<circle cx="0" cy="-18" r="' + badgeR + '" fill="#faf8f1" filter="url(#' + uid + '_bShadow)"/>' +
                iconInner +
                titleSvg +
                subSvg +
                '</g>'
            );
        });

        container.innerHTML =
            '<div class="vr-sw-root">' +
            '<svg class="vr-sw-pointer" viewBox="0 0 40 48" aria-hidden="true">' +
            '<path d="M20 46 C15 36 4 24 4 14 A16 16 0 1 1 36 14 C36 24 25 36 20 46 Z" fill="url(#' + uid + '_ptr)" stroke="#8c6213" stroke-width="1.5"/>' +
            '<path d="M20 40 C16 32 9 22 9 14 A11 11 0 0 1 20 3" fill="none" stroke="rgba(255,255,255,0.55)" stroke-width="1.5" stroke-linecap="round"/>' +
            '</svg>' +
            '<svg class="vr-sw-svg" viewBox="0 0 360 360" role="img" aria-label="Spin and Win Wheel">' +
            '<defs>' + defs.join('') + '</defs>' +
            '<circle cx="' + cx + '" cy="' + cy + '" r="172" fill="#163a1d"/>' +
            '<circle cx="' + cx + '" cy="' + cy + '" r="163" fill="url(#' + uid + '_goldRim)"/>' +
            '<g class="vr-sw-rotor" id="' + uid + '_rotor" clip-path="url(#' + uid + '_innerClip)">' +
            wedges.join('') +
            dividers.join('') +
            labels.join('') +
            '</g>' +
            '</svg>' +
            '<button type="button" class="vr-sw-btn" id="' + uid + '_btn" aria-label="Spin Now">' +
            '<span class="vr-sw-btn-lbl">SPIN<br>NOW</span>' +
            '<svg class="vr-sw-btn-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">' +
            '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/></svg>' +
            '</button>' +
            '</div>';

        var rotor = document.getElementById(uid + '_rotor');
        var btn = document.getElementById(uid + '_btn');
        var currentDeg = 0;
        var spinning = false;

        var api = {
            slices: slices,
            spinTo: function (targetSliceId, onDone) {
                if (spinning) return;
                spinning = true;
                btn.disabled = true;
                btn.classList.add('is-spinning');

                var wonIdx = slices.findIndex(function (s) { return s.id === targetSliceId; });
                if (wonIdx < 0) wonIdx = Math.floor(Math.random() * n);

                var targetAngleMod = (360 - (wonIdx * step) % 360) % 360;
                var currentMod = ((currentDeg % 360) + 360) % 360;
                var delta = (targetAngleMod - currentMod + 360) % 360;
                currentDeg += 360 * 5 + delta;

                if (rotor) {
                    rotor.style.transform = 'rotate(' + currentDeg + 'deg)';
                }

                setTimeout(function () {
                    btn.classList.remove('is-spinning');
                    spinning = false;
                    if (typeof onDone === 'function') onDone(slices[wonIdx], wonIdx);
                }, 3300);
            },
            reset: function () {
                spinning = false;
                btn.disabled = false;
                btn.classList.remove('is-spinning');
            }
        };

        btn.addEventListener('click', function () {
            if (spinning) return;
            if (typeof opts.onSpin === 'function') {
                opts.onSpin(api);
            }
        });

        return api;
    };
})();
