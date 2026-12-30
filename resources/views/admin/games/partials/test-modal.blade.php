@if(!empty($testPayload))
<style>
    @keyframes vrPopIn { 0% { transform: scale(.7); opacity: 0; } 70% { transform: scale(1.06); opacity: 1; } 100% { transform: scale(1); } }
    @keyframes vrFloat { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }
    @keyframes vrConfettiFall { 0% { transform: translateY(-20px) rotate(0deg); opacity: 1; } 100% { transform: translateY(160px) rotate(360deg); opacity: 0; } }
    @keyframes vrBalloonFloat { 0% { transform: translateY(120px) scale(.7); opacity: 0; } 15% { opacity: .95; } 100% { transform: translateY(-220px) scale(1.05); opacity: 0; } }
    @keyframes vrBoxLidOpen { 0% { transform: translateY(0) rotate(0deg); } 40% { transform: translateY(-16px) rotate(-14deg); } 70% { transform: translateY(-12px) rotate(8deg); } 100% { transform: translateY(-14px) rotate(-6deg); } }
    @keyframes vrPopperBlast { 0% { transform: scale(0) translate(0, 0); opacity: 1; } 60% { opacity: 1; } 100% { transform: scale(1.3) translate(var(--tx, 40px), var(--ty, -60px)); opacity: 0; } }
    .vr-test-modal .btn-vr { background: #263D25; color: #fff; border: 1.5px solid #263D25; font-weight: 600; transition: all .2s; }
    .vr-test-modal .btn-vr:hover { background: #1e311d; border-color: #1e311d; color: #fff; }
    .vr-congrats-anim { animation: vrPopIn .45s ease-out; }
    .vr-trophy-float { animation: vrFloat 2s ease-in-out infinite; display: inline-block; }
    .vr-confetti-dot { position: absolute; width: 8px; height: 8px; border-radius: 2px; animation: vrConfettiFall 2.2s linear infinite; pointer-events: none; }
    .vr-balloon { position: absolute; bottom: -20px; width: 22px; height: 28px; border-radius: 50% 50% 50% 50% / 45% 45% 55% 55%; animation: vrBalloonFloat 3.4s ease-out infinite; pointer-events: none; z-index: 1; }
    .vr-balloon::after { content: ''; position: absolute; bottom: -10px; left: 50%; width: 1px; height: 10px; background: rgba(0,0,0,.25); }
    .vr-popper-spark { position: absolute; width: 8px; height: 8px; border-radius: 50%; animation: vrPopperBlast 1.2s ease-out infinite; pointer-events: none; z-index: 2; }
    .vr-celeb-layer { position: absolute; inset: 0; overflow: hidden; pointer-events: none; z-index: 1; }
    .vr-ribbon { position: absolute; top: -18px; width: 8px; height: 18px; border-radius: 2px; animation: vrConfettiFall 2.4s linear infinite; }
    .vr-balloon-emoji { position: absolute; bottom: -30px; font-size: 1.7rem; animation: vrBalloonFloat 3.2s ease-out infinite; }
    .vr-popper-emoji { position: absolute; font-size: 1.6rem; animation: vrPopperBlast 1.3s ease-out infinite; }
    .vr-fv-box { cursor: pointer; border: 2px dashed #263D25; border-radius: 14px; padding: 14px 8px; transition: transform .2s, background .2s; background: #f8faf8; }
    .vr-fv-box:hover { transform: translateY(-3px); background: #eaf3ea; }
</style>
<script src="{{ asset('js/vr-spin-wheel.js') }}?v=1.3" nonce="{{ $cspNonce }}"></script>

{{-- Step 1 & 2: Play Game -> Reward Preview Modal (Mirrors Storefront #vrFirstVisitGamesModal) --}}
<div class="modal fade vr-test-modal" id="vrTestGameModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mx-auto" style="max-width:340px;">
        <div class="modal-content text-center p-4 position-relative" style="border-radius:20px;border:3px solid #f59e0b;background:linear-gradient(135deg,#fffbeb 0%,#f0fdf4 50%,#eff6ff 100%);box-shadow:0 20px 50px rgba(245,158,11,.25);">
            <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close" style="z-index:20;"></button>
            <div id="vrTestGameStage">
                <span class="badge bg-success-subtle text-success mb-2" id="vrTestGameBadge">Play &amp; Win</span>
                <h4 class="fw-bold mb-1" id="vrTestGameTitle">Try Your Luck!</h4>
                <p class="text-muted small mb-3" id="vrTestGameSub">Play now to unlock a secret reward.</p>
                <div id="vrTestGameBody"></div>
            </div>
            <div id="vrTestRewardStage" class="d-none text-center position-relative" style="margin:-1.5rem;border-radius:20px;overflow:visible;">
                <div class="vr-celeb-layer" id="vrTestCelebLayer" style="z-index:10;inset:-30px;"></div>
                <div class="overflow-hidden bg-white" style="border-radius:20px;">
                    <div class="position-relative d-flex align-items-start justify-content-center p-3" style="height:300px;background:linear-gradient(135deg,#1e3a24 0%,#15803d 100%);">
                        <img id="vrTestRewardImg" src="" alt="Reward" class="d-none" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0;">
                        <div style="position:absolute;inset:0;background:rgba(21,128,61,0.32);z-index:1;"></div>
                        <span class="badge rounded-pill bg-white text-success fw-bold px-3 py-2 shadow-sm position-relative" style="z-index:2;font-size:0.75rem;letter-spacing:.5px;">🎁 YOU WON A REWARD!</span>
                        <div class="fs-1 text-white position-relative align-self-center d-none" id="vrTestRewardIcon" style="z-index:2;"><i class="bi bi-gift-fill"></i></div>
                    </div>
                    <div class="p-3">
                        <h6 class="fw-bold text-dark mb-1" id="vrTestRewardTitle">You Won!</h6>
                        <p class="text-muted mb-2" style="font-size:0.78rem;" id="vrTestRewardSub"></p>
                        <button type="button" class="btn btn-sm btn-vr w-100 rounded-pill py-1.5 fw-semibold mb-1" id="vrTestClaimBtn">Claim Reward</button>
                        <div class="text-muted mb-1" style="font-size:10.5px;">Test Mode: skips WhatsApp OTP and opens final reward page</div>
                        <button type="button" class="btn btn-sm btn-link text-muted text-decoration-none p-0" style="font-size:0.78rem;" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Step 3: Final Reward Granted Modal (Mirrors Storefront #vrGameCongratsModal) --}}
<div class="modal fade vr-test-modal" id="vrTestCongratsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mx-auto" style="max-width:340px;">
        <div class="modal-content text-center p-0 border-0 position-relative vr-congrats-anim" style="border-radius:24px;box-shadow:0 25px 60px rgba(0,0,0,.35);overflow:visible;">
            <div class="vr-celeb-layer" id="vrTestCgCelebLayer" style="z-index:10;inset:-30px;">
                <div class="vr-confetti-dot" style="left:12%;background:#f59e0b;animation-delay:0s;"></div>
                <div class="vr-confetti-dot" style="left:28%;background:#ec4899;animation-delay:.3s;"></div>
                <div class="vr-confetti-dot" style="left:48%;background:#10b981;animation-delay:.6s;"></div>
                <div class="vr-confetti-dot" style="left:68%;background:#ef4444;animation-delay:.2s;"></div>
                <div class="vr-confetti-dot" style="left:85%;background:#3b82f6;animation-delay:.5s;"></div>
                <div class="vr-balloon" style="left:8%;background:#ef4444;animation-delay:0s;"></div>
                <div class="vr-balloon" style="left:22%;background:#f59e0b;animation-delay:.7s;"></div>
                <div class="vr-balloon" style="left:76%;background:#10b981;animation-delay:.3s;"></div>
                <div class="vr-balloon" style="left:88%;background:#3b82f6;animation-delay:1s;"></div>
                <div class="vr-popper-spark" style="left:15%;top:25%;background:#f59e0b;--tx:-45px;--ty:-55px;"></div>
                <div class="vr-popper-spark" style="left:85%;top:25%;background:#10b981;--tx:45px;--ty:-55px;animation-delay:.25s;"></div>
            </div>
            <div class="overflow-hidden bg-white" style="border-radius:24px;">
                <div class="position-relative d-flex align-items-start justify-content-center p-3" style="height:290px;background:linear-gradient(135deg,#1e3a24 0%,#15803d 100%);">
                    <img id="vrTestCgImg" src="" alt="Reward" class="d-none" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0;">
                    <div style="position:absolute;inset:0;background:rgba(21,128,61,0.32);z-index:1;"></div>
                    <span class="badge rounded-pill bg-white text-success fw-bold px-3 py-2 shadow-sm position-relative" style="z-index:2;font-size:0.75rem;letter-spacing:.5px;">🎁 CONGRATULATIONS!</span>
                    <div class="fs-1 text-warning position-relative align-self-center d-none" id="vrTestCgIcon" style="z-index:2;"><i class="bi bi-trophy-fill"></i></div>
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close" style="z-index:3;"></button>
                </div>
                <div class="p-3">
                    <h6 class="fw-bold text-dark mb-1" id="vrTestCgRewardTitle">Your reward is unlocked!</h6>
                    <div class="rounded-3 p-2 my-2 bg-light" style="border:1.5px dashed #15803d;">
                        <div class="text-muted" style="font-size:0.68rem;letter-spacing:.5px;text-transform:uppercase;">Coupon Code</div>
                        <div class="fs-5 fw-bold text-success font-monospace mb-1" id="vrTestCgCode">---</div>
                        <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 py-1" style="font-size:0.75rem;" id="vrTestCgCopyBtn"><i class="bi bi-clipboard me-1"></i>Copy Coupon Code</button>
                    </div>
                    <p class="text-muted mb-2" style="font-size:0.75rem;">
                        Saved in your dashboard ·
                        <a href="{{ $testPayload['couponsUrl'] }}" target="_blank" class="fw-semibold text-success text-decoration-underline">My Coupons</a>
                    </p>
                    <button type="button" class="btn btn-sm btn-vr w-100 rounded-pill py-1.5 fw-semibold mb-1" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-sm btn-link text-success text-decoration-none p-0" style="font-size:0.75rem;" id="vrTestPlayAgainBtn"><i class="bi bi-arrow-repeat me-1"></i>Play Again</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script nonce="{{ $cspNonce }}">
(function() {
    var payload = @json($testPayload);
    var currentWon = null;
    var scratchDrawing = false;
    window.addEventListener('mouseup', function() { scratchDrawing = false; });

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function pickReward(rewardId) {
        if (rewardId && payload.rewardsById && payload.rewardsById[rewardId]) {
            return payload.rewardsById[rewardId];
        }
        var pool = (payload.rewards && payload.rewards.length) ? payload.rewards : (payload.fallbackRewards || []);
        if (!pool.length) {
            return {
                id: 0,
                title: 'Sample 10% OFF',
                subtitle: 'Add an active reward to see your real prize here.',
                coupon_code: 'TEST10',
                valid_days: 30,
                image: null,
                is_sample: true
            };
        }
        var total = pool.reduce(function(sum, r) { return sum + Math.max(1, parseInt(r.weight, 10) || 1); }, 0);
        var rand = Math.random() * total;
        var run = 0;
        for (var i = 0; i < pool.length; i++) {
            run += Math.max(1, parseInt(pool[i].weight, 10) || 1);
            if (rand <= run) return pool[i];
        }
        return pool[0];
    }

    function formatExpiry(validDays) {
        var d = parseInt(validDays, 10);
        if (!d || d < 1) return null;
        var dt = new Date();
        dt.setDate(dt.getDate() + d);
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        return String(dt.getDate()).padStart(2, '0') + ' ' + months[dt.getMonth()] + ' ' + dt.getFullYear();
    }

    function vrLaunchCelebration(layerId) {
        var layer = document.getElementById(layerId);
        if (!layer) return;
        layer.innerHTML = '';
        var colors = ['#ef4444', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6', '#ec4899'];
        for (var i = 0; i < 18; i++) {
            var rib = document.createElement('div');
            rib.className = 'vr-ribbon';
            rib.style.left = (Math.random() * 94 + 3) + '%';
            rib.style.background = colors[i % colors.length];
            rib.style.animationDelay = (Math.random() * 1.4).toFixed(2) + 's';
            rib.style.transform = 'rotate(' + Math.floor(Math.random() * 360) + 'deg)';
            layer.appendChild(rib);
        }
        for (var b = 0; b < 6; b++) {
            var bal = document.createElement('div');
            bal.className = 'vr-balloon-emoji';
            bal.textContent = '🎈';
            bal.style.left = (8 + b * 16) + '%';
            bal.style.animationDelay = (b * 0.35).toFixed(2) + 's';
            layer.appendChild(bal);
        }
        [['🎉', '15%', '30%', '-40px', '-50px'], ['🎊', '80%', '30%', '40px', '-50px'], ['✨', '50%', '20%', '0px', '-55px']].forEach(function(p, idx) {
            var pop = document.createElement('div');
            pop.className = 'vr-popper-emoji';
            pop.textContent = p[0];
            pop.style.left = p[1];
            pop.style.top = p[2];
            pop.style.setProperty('--tx', p[3]);
            pop.style.setProperty('--ty', p[4]);
            pop.style.animationDelay = (idx * 0.25) + 's';
            layer.appendChild(pop);
        });
    }

    function showRewardStage(reward) {
        currentWon = reward;
        var dlg = document.querySelector('#vrTestGameModal .modal-dialog');
        if (dlg) dlg.style.maxWidth = '340px';
        document.getElementById('vrTestGameStage')?.classList.add('d-none');
        document.getElementById('vrTestRewardStage')?.classList.remove('d-none');
        vrLaunchCelebration('vrTestCelebLayer');
        document.getElementById('vrTestRewardTitle').textContent = 'You Won: ' + reward.title;
        document.getElementById('vrTestRewardSub').textContent = reward.subtitle || 'Login with WhatsApp OTP to claim your coupon code!';
        var img = document.getElementById('vrTestRewardImg');
        var icon = document.getElementById('vrTestRewardIcon');
        if (img && icon) {
            if (reward.image) {
                img.src = reward.image;
                img.classList.remove('d-none');
                img.style.display = 'block';
                icon.classList.add('d-none');
            } else {
                img.classList.add('d-none');
                img.style.display = 'none';
                icon.classList.remove('d-none');
            }
        }
    }

    function showCongratsModal(reward) {
        var exp = formatExpiry(reward.valid_days);
        document.getElementById('vrTestCgRewardTitle').textContent = (reward.title || 'Reward unlocked!') + (exp ? ' (Valid till ' + exp + ')' : '');
        document.getElementById('vrTestCgCode').textContent = reward.coupon_code || '---';
        var copyBtn = document.getElementById('vrTestCgCopyBtn');
        if (copyBtn) copyBtn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Copy Coupon Code';
        var cgImg = document.getElementById('vrTestCgImg');
        var cgIcon = document.getElementById('vrTestCgIcon');
        if (cgImg && cgIcon) {
            if (reward.image) {
                cgImg.src = reward.image;
                cgImg.classList.remove('d-none');
                cgImg.style.display = 'block';
                cgIcon.classList.add('d-none');
            } else {
                cgImg.classList.add('d-none');
                cgImg.style.display = 'none';
                cgIcon.classList.remove('d-none');
            }
        }
        var cgEl = document.getElementById('vrTestCongratsModal');
        if (cgEl && window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(cgEl).show();
        }
    }

    function paintScratchCanvas(ctx, w, h, colorStr) {
        var str = (colorStr || '#d49b24').trim();
        var colorMatches = str.match(/#[0-9a-fA-F]{3,8}|rgba?\([^)]+\)/g);
        if (str.toLowerCase().indexOf('gradient') !== -1 && colorMatches && colorMatches.length >= 2) {
            var grad = ctx.createLinearGradient(0, 0, w, h);
            colorMatches.forEach(function(col, idx) {
                grad.addColorStop(idx / (colorMatches.length - 1), col);
            });
            ctx.fillStyle = grad;
        } else {
            ctx.fillStyle = (colorMatches && colorMatches[0]) ? colorMatches[0] : '#d49b24';
        }
        ctx.fillRect(0, 0, w, h);
    }

    function renderGame() {
        currentWon = null;
        document.getElementById('vrTestGameStage')?.classList.remove('d-none');
        document.getElementById('vrTestRewardStage')?.classList.add('d-none');
        var layer = document.getElementById('vrTestCelebLayer');
        if (layer) layer.innerHTML = '';

        var pick = payload.gameType;
        var dlg = document.querySelector('#vrTestGameModal .modal-dialog');
        if (dlg) dlg.style.maxWidth = (pick === 'spin_wheel') ? '580px' : '340px';
        var gCfg = payload.config || {};
        var title = document.getElementById('vrTestGameTitle');
        var sub = document.getElementById('vrTestGameSub');
        var body = document.getElementById('vrTestGameBody');
        if (!body) return;

        if (pick === 'spin_wheel') {
            title.textContent = gCfg.modal_title || 'Spin & Win Wheel';
            sub.textContent = gCfg.modal_desc || 'Tap Spin Now in the center of the wheel!';
            body.innerHTML = '<div id="vrTestWheelMount" class="py-1"></div>';
            var mount = document.getElementById('vrTestWheelMount');
            if (mount && window.vrRenderSpinWheel) {
                window.vrRenderSpinWheel(mount, payload.rewards || [], {
                    onSpin: function(api) {
                        var won = pickReward(null);
                        api.spinTo(won.id, function() {
                            showRewardStage(won);
                        });
                    }
                });
            }
        } else if (pick === 'scratch_card') {
            title.textContent = gCfg.modal_title || 'Scratch & Win Card';
            sub.textContent = gCfg.modal_desc || 'Scratch the card below to reveal your reward!';
            var scColor = gCfg.scratch_color || '#d49b24';
            var scText = gCfg.scratch_text || 'Scratch Here to Reveal!';
            var wonScratch = pickReward(null);
            body.innerHTML = '<div class="position-relative mx-auto rounded-3 overflow-hidden border" style="width:260px;height:130px;background:#f0fdf4;"><div class="d-flex flex-column align-items-center justify-content-center h-100 px-2"><div class="fw-bold text-success">🎁 ' + esc(wonScratch.title) + '</div><small class="text-muted">Keep scratching...</small></div><canvas id="vrTestScratchCanvas" width="260" height="130" style="position:absolute;inset:0;cursor:crosshair;touch-action:none;"></canvas></div><div class="small text-muted mt-2"><i class="bi bi-hand-index-thumb me-1"></i>Drag across the card to scratch</div>';
            var canvas = document.getElementById('vrTestScratchCanvas');
            if (canvas) {
                var ctx = canvas.getContext('2d');
                paintScratchCanvas(ctx, 260, 130, scColor);
                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold 14px sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText(scText, 130, 70);
                var strokes = 0, revealed = false;
                scratchDrawing = false;
                function scratchAt(e) {
                    if (!scratchDrawing || revealed) return;
                    if (e.cancelable) e.preventDefault();
                    var rect = canvas.getBoundingClientRect();
                    var pt = e.touches ? e.touches[0] : e;
                    var x = (pt.clientX - rect.left) * (canvas.width / rect.width);
                    var y = (pt.clientY - rect.top) * (canvas.height / rect.height);
                    ctx.globalCompositeOperation = 'destination-out';
                    ctx.beginPath();
                    ctx.arc(x, y, 20, 0, Math.PI * 2);
                    ctx.fill();
                    strokes++;
                    if (strokes > 18) {
                        revealed = true;
                        setTimeout(function() { showRewardStage(wonScratch); }, 250);
                    }
                }
                canvas.addEventListener('mousedown', function(e) { scratchDrawing = true; scratchAt(e); });
                canvas.addEventListener('mousemove', scratchAt);
                canvas.addEventListener('touchstart', function(e) { scratchDrawing = true; scratchAt(e); }, { passive: false });
                canvas.addEventListener('touchend', function() { scratchDrawing = false; });
                canvas.addEventListener('touchmove', scratchAt, { passive: false });
            }
        } else if (pick === 'mystery_box') {
            title.textContent = gCfg.modal_title || 'Pick a Mystery Box';
            sub.textContent = gCfg.modal_desc || 'Choose 1 of the 3 botanical gift boxes!';
            var boxes = (gCfg.boxes && gCfg.boxes.length === 3) ? gCfg.boxes.slice() : [{ title: 'Gift Box 1' }, { title: 'Gift Box 2' }, { title: 'Gift Box 3' }];
            boxes.sort(function() { return Math.random() - 0.5; });
            body.innerHTML = '<div class="row g-2">' + boxes.map(function(b) {
                var imgHtml = b.image_url ? '<img src="' + esc(b.image_url) + '" class="rounded mb-1" style="width:48px;height:48px;object-fit:cover;">' : '<div class="fs-2 text-success"><i class="bi bi-box2-heart"></i></div>';
                return '<div class="col-4"><div class="vr-fv-box vr-test-mbox h-100" data-rid="' + esc(b.reward_id || '') + '">' + imgHtml + '<div class="small fw-semibold">' + esc(b.title || 'Gift Box') + '</div></div></div>';
            }).join('') + '</div>';
            body.querySelectorAll('.vr-test-mbox').forEach(function(el) {
                el.addEventListener('click', function() {
                    var rid = parseInt(this.getAttribute('data-rid'), 10) || null;
                    showRewardStage(pickReward(rid));
                });
            });
        } else if (pick === 'memory_match') {
            title.textContent = gCfg.modal_title || 'Botanical Memory Match';
            sub.textContent = gCfg.modal_desc || 'Tap any two matching herbs to unlock your prize!';
            var pool = (payload.ingredients || []).slice();
            pool.sort(function() { return Math.random() - 0.5; });
            if (pool.length < 2) { pool = [{ name: 'Amla', image: null }, { name: 'Neem', image: null }]; }
            var cards = [pool[0], pool[1], pool[0], pool[2] || pool[1]];
            cards.sort(function() { return Math.random() - 0.5; });
            var picked = [];
            body.innerHTML = '<div class="row g-2">' + cards.map(function(h, idx) {
                var img = h.image ? '<img src="' + esc(h.image) + '" class="rounded mb-1" style="width:48px;height:48px;object-fit:cover;">' : '<div class="fs-4 text-success mb-1"><i class="bi bi-flower1"></i></div>';
                return '<div class="col-6"><div class="vr-fv-box vr-test-mem fw-semibold" data-name="' + esc(h.name) + '" data-idx="' + idx + '">' + img + '<div class="small">' + esc(h.name) + '</div></div></div>';
            }).join('') + '</div><div id="vrTestMemMsg" class="small mt-2"></div>';
            body.querySelectorAll('.vr-test-mem').forEach(function(el) {
                el.addEventListener('click', function() {
                    var idx = this.getAttribute('data-idx');
                    if (picked.length === 1 && picked[0].idx === idx) return;
                    if (picked.length >= 2) return;
                    this.style.background = '#dcfce7';
                    this.style.borderColor = '#15803d';
                    picked.push({ idx: idx, name: this.getAttribute('data-name') });
                    if (picked.length === 2) {
                        var msg = document.getElementById('vrTestMemMsg');
                        if (picked[0].name === picked[1].name) {
                            if (msg) msg.innerHTML = '<span class="text-success fw-semibold">✓ Matched!</span>';
                            setTimeout(function() { showRewardStage(pickReward(null)); }, 450);
                        } else {
                            if (msg) msg.innerHTML = '<span class="text-danger">Not a match, try again!</span>';
                            setTimeout(function() {
                                picked = [];
                                if (msg) msg.innerHTML = '';
                                body.querySelectorAll('.vr-test-mem').forEach(function(c) {
                                    c.style.background = '#f8faf8';
                                    c.style.borderColor = '#263D25';
                                });
                            }, 600);
                        }
                    }
                });
            });
        } else {
            title.textContent = gCfg.modal_title || '3-Step Skin & Hair Quiz';
            sub.textContent = gCfg.modal_desc || 'Answer all 3 questions correctly to win!';
            var qs = (gCfg.questions && gCfg.questions.length === 3) ? gCfg.questions : [
                { question: 'Which herb is best known for hair fall control?', options: ['Bhringraj', 'Sugar', 'Salt', 'Talc'], correct: 0 },
                { question: 'Which ingredient deeply hydrates skin?', options: ['Aloe Vera', 'Chalk', 'Sand', 'Wax'], correct: 0 },
                { question: 'Which oil nourishes scalp naturally?', options: ['Amla Oil', 'Motor Oil', 'Paint', 'Glue'], correct: 0 }
            ];
            var stepIdx = 0;
            function renderQuizStep() {
                var q = qs[stepIdx];
                body.innerHTML = '<div class="small text-muted mb-1">Question ' + (stepIdx + 1) + ' of 3</div><div class="fw-semibold mb-3">' + esc(q.question) + '</div><div id="vrTestQuizMsg" class="small mb-2"></div><div class="d-grid gap-2">' + (q.options || []).map(function(opt, oi) {
                    return '<button type="button" class="btn btn-outline-success btn-sm vr-test-quiz" data-oi="' + oi + '">' + esc(opt) + '</button>';
                }).join('') + '</div>';
                body.querySelectorAll('.vr-test-quiz').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        body.querySelectorAll('.vr-test-quiz').forEach(function(b) { b.disabled = true; });
                        var chosen = parseInt(this.getAttribute('data-oi'), 10);
                        var msg = document.getElementById('vrTestQuizMsg');
                        if (chosen === parseInt(q.correct, 10)) {
                            this.classList.remove('btn-outline-success');
                            this.classList.add('btn-success');
                            if (msg) msg.innerHTML = '<span class="text-success fw-semibold">✓ Correct!</span>';
                            stepIdx++;
                            if (stepIdx >= 3) {
                                setTimeout(function() { showRewardStage(pickReward(null)); }, 550);
                            } else {
                                setTimeout(renderQuizStep, 650);
                            }
                        } else {
                            this.classList.remove('btn-outline-success');
                            this.classList.add('btn-danger');
                            body.innerHTML = '<div class="alert alert-danger py-3 mb-2 small fw-semibold">Oops! Wrong answer. Better luck next time!</div><button type="button" class="btn btn-sm btn-outline-success w-100 mb-2" id="vrTestQuizRetry">Try Again (Admin Test)</button><button type="button" class="btn btn-sm btn-secondary w-100" data-bs-dismiss="modal">Close</button>';
                            document.getElementById('vrTestQuizRetry')?.addEventListener('click', renderGame);
                        }
                    });
                });
            }
            renderQuizStep();
        }
    }

    function openTestGame() {
        renderGame();
        var modalEl = document.getElementById('vrTestGameModal');
        if (modalEl && window.bootstrap) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    }

    document.querySelectorAll('.js-open-test-game').forEach(function(btn) {
        btn.addEventListener('click', openTestGame);
    });

    document.getElementById('vrTestClaimBtn')?.addEventListener('click', function() {
        var gameModalEl = document.getElementById('vrTestGameModal');
        var reward = currentWon;
        if (!reward) return;
        if (gameModalEl && window.bootstrap) {
            var inst = bootstrap.Modal.getInstance(gameModalEl);
            if (inst) {
                gameModalEl.addEventListener('hidden.bs.modal', function onHide() {
                    gameModalEl.removeEventListener('hidden.bs.modal', onHide);
                    showCongratsModal(reward);
                });
                inst.hide();
                return;
            }
        }
        showCongratsModal(reward);
    });

    document.getElementById('vrTestPlayAgainBtn')?.addEventListener('click', function() {
        var cgEl = document.getElementById('vrTestCongratsModal');
        if (cgEl && window.bootstrap) {
            var inst = bootstrap.Modal.getInstance(cgEl);
            if (inst) {
                cgEl.addEventListener('hidden.bs.modal', function onHide() {
                    cgEl.removeEventListener('hidden.bs.modal', onHide);
                    openTestGame();
                });
                inst.hide();
                return;
            }
        }
        openTestGame();
    });

    document.getElementById('vrTestCgCopyBtn')?.addEventListener('click', function() {
        var code = document.getElementById('vrTestCgCode')?.textContent?.trim() || '';
        if (!code || code === '---') return;
        navigator.clipboard?.writeText(code);
        this.innerHTML = '<i class="bi bi-check2 me-1"></i>Copied!';
    });
})();
</script>
@endif
