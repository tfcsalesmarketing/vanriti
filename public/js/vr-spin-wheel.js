(function () {
    'use strict';

    var DEFAULT_PALETTE = ['#e89c4c', '#18472e', '#cc6b50', '#185461', '#94c09e', '#cfb15b'];
    var DEFAULT_SLICES = [
        { id: 0, title: '20% OFF', subtitle: 'Skin Powders', color: '#e89c4c', image: null },
        { id: 0, title: 'FREE Rose Powder', subtitle: 'Orders above ₹499', color: '#18472e', image: null },
        { id: 0, title: 'Flat ₹50 OFF', subtitle: 'On Best Sellers', color: '#cc6b50', image: null },
        { id: 0, title: 'Flat ₹70 OFF', subtitle: 'On Hair Combos', color: '#185461', image: null },
        { id: 0, title: 'FREE SHIPPING', subtitle: 'On All Orders', color: '#94c09e', image: null },
        { id: 0, title: 'FREE Amla Powder', subtitle: 'Buy 1 Get 1', color: '#cfb15b', image: null }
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
        return count > 0 && (sum / count) > 152;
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

    function playTickSound(audioCtx) {
        if (!audioCtx) return;
        try {
            if (audioCtx.state === 'suspended') audioCtx.resume();
            var osc = audioCtx.createOscillator();
            var gain = audioCtx.createGain();
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(680, audioCtx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(220, audioCtx.currentTime + 0.025);
            gain.gain.setValueAtTime(0.06, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.03);
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.035);
        } catch (e) {}
    }

    function injectBaseStyles() {
        if (document.getElementById('vrSpinWheelStyles')) return;
        var st = document.createElement('style');
        st.id = 'vrSpinWheelStyles';
        st.textContent =
            '.vr-sw-root{position:relative;width:100%;max-width:min(480px,86vw);aspect-ratio:1/1;margin:0 auto;user-select:none;}' +
            '.vr-sw-svg{width:100%;height:100%;display:block;overflow:visible;filter:drop-shadow(0 14px 26px rgba(13,43,23,.26));}' +
            '.vr-sw-rotor{transform-box:view-box;transform-origin:50% 50%;}' +
            '.vr-sw-pointer{position:absolute;top:-4.2%;left:50%;transform:translateX(-50%) rotate(0deg);transform-origin:50% 24%;width:15%;height:auto;z-index:8;pointer-events:none;filter:drop-shadow(0 4px 6px rgba(0,0,0,.32));will-change:transform;}' +
            '.vr-sw-btn{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:26.5%;height:26.5%;border-radius:50%;border:0;padding:0;cursor:pointer;z-index:9;' +
            'background:radial-gradient(circle at 32% 24%,#2d6338 0%,#123a21 62%,#0a2314 100%);' +
            'box-shadow:0 0 0 3px #f4dfa0,0 0 0 5.5px #a87b23,0 0 0 8.5px rgba(244,223,160,.38),0 8px 18px rgba(0,0,0,.45),inset 0 2px 6px rgba(255,255,255,.18);' +
            'color:#f6df9d;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;transition:transform .16s ease,box-shadow .16s ease;}' +
            '.vr-sw-btn:hover:not(:disabled){transform:translate(-50%,-50%) scale(1.06);box-shadow:0 0 0 3px #fff0bc,0 0 0 5.5px #c1922e,0 0 0 9px rgba(244,223,160,.45),0 10px 22px rgba(0,0,0,.5);}' +
            '.vr-sw-btn:active:not(:disabled){transform:translate(-50%,-50%) scale(.95);}' +
            '.vr-sw-btn:disabled{opacity:.92;cursor:default;}' +
            '.vr-sw-btn-lbl{font-weight:800;font-size:clamp(8px,2.1vw,13px);line-height:1;letter-spacing:1.1px;text-transform:uppercase;color:#f5dfa0;text-shadow:0 1px 2px rgba(0,0,0,.45);}' +
            '.vr-sw-btn-arrow{width:clamp(22px,6vw,40px);height:auto;margin-top:2px;transition:transform .5s ease;}' +
            '.vr-sw-btn.is-spinning .vr-sw-btn-arrow{opacity:.65;}';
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
        var cx = 180, cy = 180;
        var R = 148;           // Wedge radius (leaves crisp dark-emerald outer peg rim)
        var rimInnerR = 149;   // Thin inner gold border
        var pegRingR = 160;    // Orbit radius of golden outer dots
        var pegsCount = n * 3; // 3 dots per slice so pegs hit wedge boundaries + evenly between
        var pegStep = 360 / pegsCount;

        // Compact balanced typography & radial placement matching reference image
        var badgeR = n >= 7 ? 15 : 19;
        var titleR = n >= 7 ? 124 : 126;
        var subR = n >= 7 ? 114 : 115;
        var imgR = n >= 7 ? 83 : 82;
        var titleFont = n >= 7 ? 7.2 : (n >= 6 ? 8.2 : 9.2);
        var subFont = n >= 7 ? 5.2 : (n >= 6 ? 6.0 : 6.6);
        var maxTitleChars = n >= 7 ? 13 : 16;
        var maxSubChars = n >= 7 ? 15 : 18;

        var defs = [
            '<linearGradient id="' + uid + '_goldOuter" x1="0" y1="0" x2="1" y2="1">' +
            '<stop offset="0%" stop-color="#faecc0"/><stop offset="28%" stop-color="#c9952c"/>' +
            '<stop offset="56%" stop-color="#fff3cc"/><stop offset="82%" stop-color="#ab7b1c"/><stop offset="100%" stop-color="#f2d684"/>' +
            '</linearGradient>',
            '<linearGradient id="' + uid + '_goldInner" x1="0" y1="1" x2="1" y2="0">' +
            '<stop offset="0%" stop-color="#d4a644"/><stop offset="50%" stop-color="#fff0bc"/><stop offset="100%" stop-color="#b58321"/>' +
            '</linearGradient>',
            '<radialGradient id="' + uid + '_peg" cx="35%" cy="30%" r="68%">' +
            '<stop offset="0%" stop-color="#fff8d6"/><stop offset="45%" stop-color="#e5b856"/><stop offset="100%" stop-color="#8b5e10"/>' +
            '</radialGradient>',
            '<linearGradient id="' + uid + '_leaf" x1="0" y1="0" x2="1" y2="1">' +
            '<stop offset="0%" stop-color="#fff3c6"/><stop offset="48%" stop-color="#dfb14b"/><stop offset="100%" stop-color="#9e6d16"/>' +
            '</linearGradient>',
            '<clipPath id="' + uid + '_innerClip"><circle cx="' + cx + '" cy="' + cy + '" r="' + R + '"/></clipPath>',
            '<filter id="' + uid + '_bShadow" x="-30%" y="-30%" width="160%" height="160%"><feDropShadow dx="0" dy="2" stdDeviation="2" flood-opacity="0.2"/></filter>',
            '<filter id="' + uid + '_pegShadow" x="-40%" y="-40%" width="180%" height="180%"><feDropShadow dx="0" dy="1" stdDeviation="1.1" flood-opacity="0.45"/></filter>'
        ];

        var wedges = [];
        var dividers = [];
        var contents = [];
        var pegs = [];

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
            dividers.push('<line x1="' + cx + '" y1="' + cy + '" x2="' + edgePt.x.toFixed(2) + '" y2="' + edgePt.y.toFixed(2) + '" stroke="#f4e6bf" stroke-width="1.4" stroke-opacity="0.72"/>');

            var light = isLightColor(rawColor);
            var textColor = light ? '#13301c' : '#ffffff';
            var subColor = light ? 'rgba(19,48,28,0.82)' : 'rgba(255,255,255,0.88)';
            var normDeg = ((midDeg % 360) + 360) % 360;
            var flipText = (normDeg > 105 && normDeg < 255);

            var titleText = truncate(s.title || 'Reward', maxTitleChars);
            var subText = truncate(s.subtitle || '', maxSubChars);

            // Text block positioned near outer arc following the wedge tangent (flipped upright on bottom wedges)
            var tY = cy - titleR;
            var sY = cy - subR;
            var textGroup;
            if (flipText) {
                var pivotY = (tY + sY) / 2;
                textGroup =
                    '<g transform="rotate(180,' + cx + ',' + pivotY.toFixed(1) + ')">' +
                    '<text x="' + cx + '" y="' + (pivotY - 1.5).toFixed(1) + '" text-anchor="middle" font-family="Plus Jakarta Sans,Inter,system-ui,sans-serif" font-weight="800" font-size="' + titleFont + '" fill="' + textColor + '">' + esc(titleText) + '</text>' +
                    (subText ? '<text x="' + cx + '" y="' + (pivotY + subFont + 3).toFixed(1) + '" text-anchor="middle" font-family="Plus Jakarta Sans,Inter,system-ui,sans-serif" font-weight="500" font-size="' + subFont + '" fill="' + subColor + '">' + esc(subText) + '</text>' : '') +
                    '</g>';
            } else {
                textGroup =
                    '<text x="' + cx + '" y="' + tY.toFixed(1) + '" text-anchor="middle" font-family="Plus Jakarta Sans,Inter,system-ui,sans-serif" font-weight="800" font-size="' + titleFont + '" fill="' + textColor + '">' + esc(titleText) + '</text>' +
                    (subText ? '<text x="' + cx + '" y="' + sY.toFixed(1) + '" text-anchor="middle" font-family="Plus Jakarta Sans,Inter,system-ui,sans-serif" font-weight="500" font-size="' + subFont + '" fill="' + subColor + '">' + esc(subText) + '</text>' : '');
            }

            // Round cream product image badge closer to center hub
            var imgCy = cy - imgR;
            var badgeCid = uid + '_bc' + i;
            var iconInner;
            if (s.image) {
                defs.push('<clipPath id="' + badgeCid + '"><circle cx="' + cx + '" cy="' + imgCy.toFixed(1) + '" r="' + (badgeR - 2.2) + '"/></clipPath>');
                iconInner = '<image href="' + esc(s.image) + '" x="' + (cx - (badgeR - 2.2)).toFixed(1) + '" y="' + (imgCy - (badgeR - 2.2)).toFixed(1) + '" width="' + ((badgeR - 2.2) * 2).toFixed(1) + '" height="' + ((badgeR - 2.2) * 2).toFixed(1) + '" preserveAspectRatio="xMidYMid slice" clip-path="url(#' + badgeCid + ')"/>';
            } else {
                iconInner = '<text x="' + cx + '" y="' + (imgCy + 1).toFixed(1) + '" text-anchor="middle" font-size="' + (badgeR * 0.88) + '" dominant-baseline="middle">🎁</text>';
            }

            // Counter-rotate just the image circle so product jar always stays upright relative to its wedge viewer
            contents.push(
                '<g transform="rotate(' + midDeg.toFixed(2) + ',' + cx + ',' + cy + ')">' +
                textGroup +
                '<circle cx="' + cx + '" cy="' + imgCy.toFixed(1) + '" r="' + badgeR + '" fill="#faf8f1" filter="url(#' + uid + '_bShadow)"/>' +
                '<g transform="rotate(' + (-midDeg).toFixed(2) + ',' + cx + ',' + imgCy.toFixed(1) + ')">' +
                iconInner +
                '</g>' +
                '</g>'
            );
        });

        // Metallic golden dots evenly spaced around the dark-emerald outer rim
        for (var p = 0; p < pegsCount; p++) {
            var pDeg = p * pegStep;
            var pt = polar(cx, cy, pegRingR, pDeg);
            pegs.push('<circle cx="' + pt.x.toFixed(2) + '" cy="' + pt.y.toFixed(2) + '" r="3.9" fill="url(#' + uid + '_peg)" filter="url(#' + uid + '_pegShadow)"/>');
        }

        container.innerHTML =
            '<div class="vr-sw-root">' +
            // Ayurvedic golden leaf flapper knob that collides & sticks with outer dots
            '<svg class="vr-sw-pointer" id="' + uid + '_ptr" viewBox="0 0 60 56" aria-hidden="true">' +
            '<defs><linearGradient id="' + uid + '_lf" x1="0" y1="0" x2="1" y2="1">' +
            '<stop offset="0%" stop-color="#fff4ca"/><stop offset="50%" stop-color="#dfb14b"/><stop offset="100%" stop-color="#9a6b14"/>' +
            '</linearGradient></defs>' +
            '<path d="M30 51 C24 38 11 26 7 15 C15 14 23 19 28 29 C23 19 25 9 30 3 C35 9 37 19 32 29 C37 19 45 14 53 15 C49 26 36 38 30 51 Z" fill="url(#' + uid + '_lf)" stroke="#7c5410" stroke-width="1.3" stroke-linejoin="round"/>' +
            '<path d="M30 47 L30 9" stroke="rgba(255,255,255,0.65)" stroke-width="1.1" stroke-linecap="round"/>' +
            '</svg>' +
            '<svg class="vr-sw-svg" viewBox="0 0 360 360" role="img" aria-label="Spin and Win Wheel">' +
            '<defs>' + defs.join('') + '</defs>' +
            // Static outer brushed-gold frame + deep emerald rim track
            '<circle cx="' + cx + '" cy="' + cy + '" r="175" fill="url(#' + uid + '_goldOuter)"/>' +
            '<circle cx="' + cx + '" cy="' + cy + '" r="169.5" fill="#133a22"/>' +
            '<circle cx="' + cx + '" cy="' + cy + '" r="150.5" fill="url(#' + uid + '_goldInner)"/>' +
            // Rotating rotor (symmetric invisible anchor circle guarantees dead-center spin around 180,180)
            '<g class="vr-sw-rotor" id="' + uid + '_rotor">' +
            '<circle cx="' + cx + '" cy="' + cy + '" r="175" fill="none" pointer-events="none"/>' +
            '<g clip-path="url(#' + uid + '_innerClip)">' +
            wedges.join('') +
            dividers.join('') +
            contents.join('') +
            '</g>' +
            pegs.join('') +
            '</g>' +
            '</svg>' +
            '<button type="button" class="vr-sw-btn" id="' + uid + '_btn" aria-label="Spin Now">' +
            '<span class="vr-sw-btn-lbl">SPIN</span>' +
            '<svg class="vr-sw-btn-arrow" viewBox="0 0 64 20" fill="none">' +
            '<path d="M8 10 Q 32 19 52 9" stroke="#f5dfa0" stroke-width="3.2" stroke-linecap="round"/>' +
            '<path d="M47 4 L57 8 L49 16" fill="#f5dfa0"/>' +
            '</svg>' +
            '</button>' +
            '</div>';

        var rotor = document.getElementById(uid + '_rotor');
        var ptrEl = document.getElementById(uid + '_ptr');
        var btn = document.getElementById(uid + '_btn');
        var currentDeg = 0;
        var spinning = false;
        var rafId = null;
        var lastPegIndex = Math.floor(currentDeg / pegStep);

        var api = {
            slices: slices,
            spinTo: function (targetSliceId, onDone) {
                if (spinning) return;
                spinning = true;
                btn.disabled = true;
                btn.classList.add('is-spinning');

                var audioCtx = null;
                try {
                    var AC = window.AudioContext || window.webkitAudioContext;
                    if (AC) audioCtx = new AC();
                } catch (e) {}

                var wonIdx = slices.findIndex(function (s) { return s.id === targetSliceId; });
                if (wonIdx < 0) wonIdx = Math.floor(Math.random() * n);

                var startDeg = currentDeg;
                var targetAngleMod = (360 - (wonIdx * step) % 360) % 360;
                var currentMod = ((startDeg % 360) + 360) % 360;
                var delta = (targetAngleMod - currentMod + 360) % 360;
                var totalDelta = 360 * 5 + delta;
                var duration = 4200;
                var startTime = performance.now();

                var ptrAngle = 0;
                var ptrVel = 0;
                var stickHold = 0;

                function animate(now) {
                    var elapsed = now - startTime;
                    var t = Math.min(elapsed / duration, 1);
                    // Smooth quintic ease-out for thrilling slow-down near pegs
                    var eased = 1 - Math.pow(1 - t, 4.2);
                    currentDeg = startDeg + totalDelta * eased;

                    if (rotor) {
                        rotor.setAttribute('transform', 'rotate(' + currentDeg.toFixed(2) + ' ' + cx + ' ' + cy + ')');
                    }

                    // Detect golden peg collision under top pointer knob (0°)!
                    var curPegIdx = Math.floor((currentDeg + pegStep * 0.5) / pegStep);
                    if (curPegIdx !== lastPegIndex) {
                        lastPegIndex = curPegIdx;
                        // Deflect knob sharply as peg catches it; hold slightly longer when spinning slowly!
                        var intensity = 0.65 + (1 - Math.pow(1 - t, 2)) * 0.55;
                        ptrAngle = -26 * Math.min(intensity, 1.15);
                        ptrVel = 0;
                        stickHold = t > 0.72 ? 3 : 1;
                        playTickSound(audioCtx);
                    } else if (stickHold > 0) {
                        // Brief "sticking" moment against the dot before slipping free
                        stickHold--;
                    } else {
                        // Damped spring snap-back
                        var force = -ptrAngle * 0.28;
                        ptrVel = (ptrVel + force) * 0.68;
                        ptrAngle += ptrVel;
                        if (Math.abs(ptrAngle) < 0.2 && Math.abs(ptrVel) < 0.2) {
                            ptrAngle = 0;
                            ptrVel = 0;
                        }
                    }

                    // Subtle anticipation bend when a dot slides right onto the flapper edge
                    var phase = (((currentDeg + pegStep * 0.5) % pegStep) + pegStep) % pegStep;
                    var nearPeg = phase < (pegStep * 0.16) && t > 0.65 && t < 0.995
                        ? -((phase / (pegStep * 0.16)) * 10)
                        : 0;

                    if (ptrEl) {
                        ptrEl.style.transform = 'translateX(-50%) rotate(' + (ptrAngle + nearPeg).toFixed(2) + 'deg)';
                    }

                    if (t < 1) {
                        rafId = requestAnimationFrame(animate);
                    } else {
                        // Final crisp settle on pointer knob
                        var settleStart = performance.now();
                        var settleFrom = ptrAngle;
                        function settle(sn) {
                            var st = Math.min((sn - settleStart) / 260, 1);
                            var val = settleFrom * (1 - st) * Math.cos(st * Math.PI * 2);
                            if (ptrEl) {
                                ptrEl.style.transform = 'translateX(-50%) rotate(' + val.toFixed(2) + 'deg)';
                            }
                            if (st < 1) {
                                requestAnimationFrame(settle);
                            } else {
                                if (ptrEl) ptrEl.style.transform = 'translateX(-50%) rotate(0deg)';
                                btn.classList.remove('is-spinning');
                                spinning = false;
                                if (audioCtx) {
                                    try { audioCtx.close(); } catch (e) {}
                                }
                                if (typeof onDone === 'function') onDone(slices[wonIdx], wonIdx);
                            }
                        }
                        requestAnimationFrame(settle);
                    }
                }

                rafId = requestAnimationFrame(animate);
            },
            reset: function () {
                if (rafId) cancelAnimationFrame(rafId);
                spinning = false;
                btn.disabled = false;
                btn.classList.remove('is-spinning');
                if (ptrEl) ptrEl.style.transform = 'translateX(-50%) rotate(0deg)';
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
