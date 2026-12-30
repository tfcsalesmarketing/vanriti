@extends('storefront.layouts.app')

@section('title', 'Play & Win Rewards — ' . store_name())

@section('content')
<style>
    .vr-games-hero { background: linear-gradient(135deg, #263D25 0%, #4b6b3c 100%); color: #fff; border-radius: 20px; padding: 36px 24px; }
    .vr-game-card { background: #fff; border: 1px solid #e6e2d6; border-radius: 18px; padding: 24px; height: 100%; box-shadow: 0 6px 24px rgba(38,61,37,0.06); transition: transform 0.2s ease; }
    .vr-game-card:hover { transform: translateY(-4px); }
    .vr-wheel-wrap { position: relative; width: 220px; height: 220px; margin: 0 auto 16px; }
    .vr-wheel { width: 100%; height: 100%; border-radius: 50%; border: 6px solid #f59e0b; box-shadow: 0 8px 24px rgba(245,158,11,.35); background: conic-gradient(#ef4444 0deg 60deg, #f59e0b 60deg 120deg, #10b981 120deg 180deg, #3b82f6 180deg 240deg, #8b5cf6 240deg 300deg, #ec4899 300deg 360deg); transition: transform 3.2s cubic-bezier(0.17, 0.67, 0.12, 0.99); }
    .vr-wheel-pointer { position: absolute; top: -10px; left: 50%; transform: translateX(-50%); width: 0; height: 0; border-left: 10px solid transparent; border-right: 10px solid transparent; border-top: 18px solid #dc2626; z-index: 3; }
    .vr-mystery-box { font-size: 2.5rem; padding: 18px; border-radius: 14px; background: #faf8f4; border: 2px dashed #6f8736; cursor: pointer; transition: transform 0.2s; }
    .vr-mystery-box:hover { transform: scale(1.08); background: #eef2e3; }
    .vr-mem-card { aspect-ratio: 1/1; border-radius: 12px; background: #263D25; color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; cursor: pointer; user-select: none; font-size: 0.82rem; transition: transform 0.2s; }
    .vr-mem-card.flipped { background: #eef2e3; color: #263D25; border: 2px solid #263D25; }
    #vrScratchCanvas { border-radius: 12px; cursor: crosshair; touch-action: none; display: block; margin: 0 auto; }
</style>

<div class="container py-4 py-md-5">
    <div class="vr-games-hero text-center mb-4">
        <span class="badge bg-light text-dark rounded-pill px-3 py-2 mb-2">VANRITI REWARDS</span>
        <h1 class="fw-bold mb-2">Play &amp; Win Exclusive Rewards</h1>
        <p class="mb-0 opacity-90 small">Login via WhatsApp OTP to play once every 7 days and unlock secret Fastrr Checkout coupons or free botanicals.</p>
    </div>

    @if($recentPlay)
        <div class="alert alert-success d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <strong>Your Active Reward:</strong> {{ $recentPlay->reward_title }} —
                <code class="fs-6 ms-1" id="vrRecentCoupon">{{ $recentPlay->coupon_code }}</code>
                <span class="text-muted small ms-2">(Next play on {{ $recentPlay->played_at->addDays(7)->format('d M Y') }})</span>
            </div>
            <button type="button" class="btn btn-sm btn-outline-dark js-copy-code" data-code="{{ $recentPlay->coupon_code }}">Copy Code</button>
        </div>
    @endif

    <div class="row g-4">
        @foreach($shuffledGames as $gKey)
            <div class="col-md-6 col-lg-4">
                <div class="vr-game-card text-center">
                    <h4 class="fw-bold mb-1">{{ $gameTypes[$gKey] }}</h4>
                    <p class="text-muted small mb-3">Win instant Fastrr Checkout rewards</p>

                    @if($gKey === 'spin_wheel')
                        <div id="vrPageWheelMount" class="py-1"></div>
                    @elseif($gKey === 'scratch_card')
                        <div class="position-relative d-inline-block mb-3">
                            <div class="p-4 rounded-3 border bg-light fw-bold text-success" style="width:240px;height:120px;display:flex;align-items:center;justify-content:center;">
                                Scratch to Reveal!
                            </div>
                            <canvas id="vrScratchCanvas" width="240" height="120" class="position-absolute top-0 start-0"></canvas>
                        </div>
                        <div class="small text-muted">Drag finger or mouse over the card</div>
                    @elseif($gKey === 'mystery_box')
                        <div class="row g-2 my-3">
                            @for($b = 1; $b <= 3; $b++)
                                <div class="col-4">
                                    <div class="vr-mystery-box js-mystery-box" role="button"><i class="bi bi-gift text-success"></i></div>
                                </div>
                            @endfor
                        </div>
                        <div class="small text-muted">Tap any mystery box to open</div>
                    @elseif($gKey === 'memory_match')
                        <div class="row g-2 my-2" id="vrMemoryGrid">
                            @foreach(['Amla','Rose','Neem','Amla','Rose','Neem'] as $idx => $herb)
                                <div class="col-4">
                                    <div class="vr-mem-card js-mem-card" data-herb="{{ $herb }}" data-idx="{{ $idx }}">?</div>
                                </div>
                            @endforeach
                        </div>
                        <div class="small text-muted mt-2">Match all 3 botanical pairs to win</div>
                    @elseif($gKey === 'quiz')
                        <div id="vrQuizBox" class="text-start">
                            <div class="fw-semibold small mb-2" id="vrQuizQ">1. What is your primary goal?</div>
                            <div class="d-grid gap-2" id="vrQuizOpts">
                                <button type="button" class="btn btn-sm btn-outline-dark js-quiz-opt">Hair Fall &amp; Strength</button>
                                <button type="button" class="btn btn-sm btn-outline-dark js-quiz-opt">Clear &amp; Glowing Skin</button>
                                <button type="button" class="btn btn-sm btn-outline-dark js-quiz-opt">Daily Wellness</button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- Win Modal --}}
<div class="modal fade" id="vrGameWinModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mx-auto" style="max-width:340px;">
        <div class="modal-content text-center p-0 border-0 position-relative vr-congrats-anim" style="border-radius:24px;box-shadow:0 25px 60px rgba(0,0,0,.35);overflow:visible;">
            <div class="vr-celeb-layer" style="z-index:10;inset:-30px;">
                <div class="vr-confetti-dot" style="left:15%;background:#f59e0b;animation-delay:0s;"></div>
                <div class="vr-confetti-dot" style="left:45%;background:#ec4899;animation-delay:.3s;"></div>
                <div class="vr-confetti-dot" style="left:75%;background:#10b981;animation-delay:.5s;"></div>
                <div class="vr-balloon" style="left:10%;background:#ef4444;animation-delay:0s;"></div>
                <div class="vr-balloon" style="left:25%;background:#f59e0b;animation-delay:.3s;"></div>
                <div class="vr-balloon" style="left:70%;background:#10b981;animation-delay:.4s;"></div>
                <div class="vr-balloon" style="left:82%;background:#3b82f6;animation-delay:.6s;"></div>
                <div class="vr-popper-spark" style="left:22%;top:25%;background:#f59e0b;--tx:-45px;--ty:-55px;"></div>
                <div class="vr-popper-spark" style="left:78%;top:25%;background:#10b981;--tx:45px;--ty:-55px;animation-delay:.25s;"></div>
            </div>
            <div class="overflow-hidden bg-white" style="border-radius:24px;">
                <div class="position-relative d-flex align-items-start justify-content-center p-3" style="height:290px;background:linear-gradient(135deg,#1e3a24 0%,#15803d 100%);">
                    <img id="vrWinImg" src="" alt="Reward" class="d-none" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0;">
                    <div style="position:absolute;inset:0;background:rgba(21,128,61,0.32);z-index:1;"></div>
                    <span class="badge rounded-pill bg-white text-success fw-bold px-3 py-2 shadow-sm position-relative" style="z-index:2;font-size:0.75rem;letter-spacing:.5px;">🎁 CONGRATULATIONS!</span>
                    <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close" style="z-index:3;"></button>
                </div>
                <div class="p-3">
                    <h6 class="fw-bold text-dark mb-1" id="vrWinTitle">Congratulations!</h6>
                    <p class="text-muted mb-2" style="font-size:0.78rem;" id="vrWinSub"></p>
                    <div class="p-2 rounded-3 mb-2 bg-light" style="border:1.5px dashed #15803d;">
                        <div class="text-muted" style="font-size:0.68rem;letter-spacing:.5px;text-transform:uppercase;">Fastrr Coupon Code</div>
                        <div class="fs-5 fw-bold text-success font-monospace" id="vrWinCode"></div>
                    </div>
                    <button type="button" class="btn btn-sm btn-vr w-100 rounded-pill py-1.5 fw-semibold js-copy-code mb-1" id="vrWinCopyBtn" data-code="">Copy Coupon Code</button>
                    <button type="button" class="btn btn-sm btn-link text-muted text-decoration-none p-0" style="font-size:0.78rem;" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Info / Already Played Modal --}}
<div class="modal fade" id="vrGameInfoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center p-4" style="border-radius:18px;border:2px solid #263D25;">
            <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Close"></button>
            <div class="fs-1 text-success mb-2"><i class="bi bi-clock-history"></i></div>
            <h5 class="fw-bold mb-2">Already Played This Week</h5>
            <p class="text-muted small mb-3" id="vrGameInfoMsg"></p>
            <button type="button" class="btn btn-vr w-100 fw-semibold" data-bs-dismiss="modal">Got It</button>
        </div>
    </div>
</div>

<script src="{{ asset('js/vr-spin-wheel.js') }}?v=1.3" nonce="{{ $cspNonce ?? '' }}"></script>
<script nonce="{{ $cspNonce ?? '' }}">
(function() {
    const csrf = '{{ csrf_token() }}';
    const playUrl = @json(route('games.play'));
    @php
        $pageSpinSlices = $rewardsByGame->get('spin_wheel', collect())->map(fn($r) => [
            'id' => $r->id,
            'title' => $r->title,
            'subtitle' => $r->subtitle,
            'color' => $r->color,
            'image' => $r->image ? image_url($r->image) : null,
        ])->values()->all();
    @endphp
    const pageSpinSlices = @json($pageSpinSlices);

    async function claimReward(gameType) {
        const res = await fetch(playUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({ game_type: gameType })
        });
        const data = await res.json();
        if (res.status === 401 || data.require_login) {
            const loginModal = document.getElementById('vrLoginModal');
            if (loginModal && window.bootstrap) new bootstrap.Modal(loginModal).show();
            else alert(data.message || 'Please login with WhatsApp OTP first.');
            return null;
        }
        if (!res.ok) {
            document.getElementById('vrGameInfoMsg').textContent = data.message || 'Could not claim reward.';
            new bootstrap.Modal(document.getElementById('vrGameInfoModal')).show();
            return null;
        }
        document.getElementById('vrWinTitle').textContent = data.reward.title;
        document.getElementById('vrWinSub').textContent = data.reward.subtitle || 'Apply this code in Fastrr Checkout!';
        var winImg = document.getElementById('vrWinImg');
        if (winImg) {
            if (data.reward.image) {
                winImg.src = data.reward.image;
                winImg.classList.remove('d-none');
            } else {
                winImg.classList.add('d-none');
            }
        }
        document.getElementById('vrWinCode').textContent = data.reward.coupon_code;
        document.getElementById('vrWinCopyBtn').dataset.code = data.reward.coupon_code;
        new bootstrap.Modal(document.getElementById('vrGameWinModal')).show();
        return data.reward;
    }

    document.querySelectorAll('.js-copy-code').forEach(btn => {
        btn.addEventListener('click', () => {
            navigator.clipboard?.writeText(btn.dataset.code || '');
            btn.textContent = 'Copied!';
            setTimeout(() => { btn.textContent = 'Copy Code'; }, 2000);
        });
    });

    // 1. Spin Wheel
    const pageWheelMount = document.getElementById('vrPageWheelMount');
    if (pageWheelMount && window.vrRenderSpinWheel) {
        window.vrRenderSpinWheel(pageWheelMount, pageSpinSlices, {
            onSpin: async (api) => {
                const res = await fetch(playUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ game_type: 'spin_wheel' })
                });
                const data = await res.json();
                if (res.status === 401 || data.require_login) {
                    api.reset();
                    const loginModal = document.getElementById('vrLoginModal');
                    if (loginModal && window.bootstrap) new bootstrap.Modal(loginModal).show();
                    else alert(data.message || 'Please login with WhatsApp OTP first.');
                    return;
                }
                if (!res.ok || !data.reward) {
                    api.reset();
                    document.getElementById('vrGameInfoMsg').textContent = data.message || 'Could not claim reward.';
                    new bootstrap.Modal(document.getElementById('vrGameInfoModal')).show();
                    return;
                }
                api.spinTo(data.reward.id, () => {
                    document.getElementById('vrWinTitle').textContent = data.reward.title;
                    document.getElementById('vrWinSub').textContent = data.reward.subtitle || 'Apply this code in Fastrr Checkout!';
                    const winImg = document.getElementById('vrWinImg');
                    if (winImg) {
                        if (data.reward.image) {
                            winImg.src = data.reward.image;
                            winImg.classList.remove('d-none');
                            winImg.style.display = 'block';
                        } else {
                            winImg.classList.add('d-none');
                        }
                    }
                    document.getElementById('vrWinCode').textContent = data.reward.coupon_code;
                    document.getElementById('vrWinCopyBtn').dataset.code = data.reward.coupon_code;
                    new bootstrap.Modal(document.getElementById('vrGameWinModal')).show();
                });
            }
        });
    }

    // 2. Mystery Box
    document.querySelectorAll('.js-mystery-box').forEach(box => {
        box.addEventListener('click', () => claimReward('mystery_box'));
    });

    // 3. Scratch Card
    const canvas = document.getElementById('vrScratchCanvas');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#96a47d';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = '#fff';
        ctx.font = 'bold 15px sans-serif';
        ctx.fillText('SCRATCH HERE', 65, 65);
        let scratched = 0, claimed = false;
        function scratch(e) {
            const rect = canvas.getBoundingClientRect();
            const x = (e.touches ? e.touches[0].clientX : e.clientX) - rect.left;
            const y = (e.touches ? e.touches[0].clientY : e.clientY) - rect.top;
            ctx.globalCompositeOperation = 'destination-out';
            ctx.beginPath();
            ctx.arc(x, y, 18, 0, Math.PI * 2);
            ctx.fill();
            scratched++;
            if (scratched > 18 && !claimed) { claimed = true; claimReward('scratch_card'); }
        }
        canvas.addEventListener('mousemove', e => { if (e.buttons === 1) scratch(e); });
        canvas.addEventListener('touchmove', scratch);
    }

    // 4. Memory Match
    let firstCard = null, matched = 0;
    document.querySelectorAll('.js-mem-card').forEach(card => {
        card.addEventListener('click', () => {
            if (card.classList.contains('flipped')) return;
            card.classList.add('flipped');
            card.textContent = card.dataset.herb;
            if (!firstCard) { firstCard = card; return; }
            if (firstCard.dataset.herb === card.dataset.herb) {
                matched++;
                firstCard = null;
                if (matched === 3) claimReward('memory_match');
            } else {
                const prev = firstCard;
                firstCard = null;
                setTimeout(() => {
                    prev.classList.remove('flipped'); prev.textContent = '?';
                    card.classList.remove('flipped'); card.textContent = '?';
                }, 600);
            }
        });
    });

    // 5. 3-Step Quiz
    let qStep = 1;
    document.querySelectorAll('.js-quiz-opt').forEach(btn => {
        btn.addEventListener('click', () => {
            qStep++;
            if (qStep === 2) document.getElementById('vrQuizQ').textContent = '2. How often do you use herbal care?';
            else if (qStep === 3) document.getElementById('vrQuizQ').textContent = '3. Preferred texture?';
            else claimReward('quiz');
        });
    });
})();
</script>
@endsection
