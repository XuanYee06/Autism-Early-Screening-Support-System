{{-- View Layer: Child Mode board (P003). Standalone page: no menus, no links, only the picture board. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $child->CFName }} – {{ __('AESSS Board') }}</title>
    <meta name="theme-color" content="#1E4799">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ \Illuminate\Support\Str::limit($child->CFName, 12, '') }}">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="{{ route('kid.manifest', $token) }}">
    <link rel="icon" href="{{ asset('pwa/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
    <style>
        *{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
        html,body{height:100%}
        body{font-family:"Segoe UI",system-ui,Arial,sans-serif;background:linear-gradient(140deg,#1B4A9C,#2459B3 50%,#1D6AA8) fixed;color:#1E3A8A;-webkit-user-select:none;user-select:none;touch-action:manipulation;-webkit-touch-callout:none;overscroll-behavior:none}
        button{font:inherit;cursor:pointer;border:none;color:inherit;background:none}
        :focus-visible{outline:4px solid #DBEAFE;outline-offset:2px}

        .head{background:linear-gradient(180deg,#3B82F6,#2563EB);box-shadow:inset 0 1px 0 rgba(255,255,255,.35);color:#fff;padding:calc(10px + env(safe-area-inset-top)) 16px 10px;display:flex;align-items:center;gap:12px}
        .me{display:flex;align-items:center;gap:10px;font-weight:800;font-size:20px;min-width:0}
        .me .av{flex:none;width:42px;height:42px;border-radius:12px;background:#DBEAFE;color:#1E3A8A;display:flex;align-items:center;justify-content:center;font-size:22px}
        .me span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .sp{flex:1}
        .pill{font-size:13px;font-weight:700;padding:6px 12px;border-radius:10px;background:#1E40AF;color:#fff}
        .pill.off{background:#DBEAFE;color:#1E3A8A}
        .hb{display:inline-flex;align-items:center;gap:8px;min-height:46px;padding:0 16px;border-radius:12px;background:rgba(255,255,255,.2);color:#fff;font-weight:700;font-size:15px;border:1px solid rgba(255,255,255,.6)}
        .hb:active{background:rgba(255,255,255,.35)}
        .hb svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}
        #install{display:none;background:#DBEAFE;color:#1E3A8A;border-color:#60A5FA}

        .sent{background:#1D4ED8;padding:10px 16px 14px;display:flex;gap:10px;align-items:stretch;flex-wrap:wrap}
        .chips{flex:1 1 280px;min-height:64px;background:#fff;border-radius:16px;padding:8px 10px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;border:3px solid #DBEAFE;box-shadow:inset 0 1px 0 #fff}
        .chips .hint{color:#475569;font-size:16px;padding:0 6px}
        .chip{display:inline-flex;align-items:center;gap:8px;background:#DBEAFE;border-radius:12px;padding:4px 12px 4px 6px;font-weight:800;font-size:18px}
        .chip img{width:36px;height:36px;border-radius:8px;object-fit:cover}
        .sbtns{display:flex;gap:8px}
        .big{min-width:64px;min-height:64px;padding:0 18px;border-radius:16px;font-weight:800;font-size:18px;display:inline-flex;align-items:center;justify-content:center;gap:8px}
        .big.go{background:#DBEAFE;color:#1E3A8A;font-size:20px;min-width:140px;box-shadow:0 4px 0 #60A5FA}
        .big.go:active{transform:translateY(3px);box-shadow:0 1px 0 #60A5FA}
        .big.mid{background:#fff;color:#1E40AF;border:3px solid #fff}
        .big.mid:active{background:#DBEAFE}
        .big svg{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:2.4;stroke-linecap:round;stroke-linejoin:round}

        .tabs{background:#2563EB;padding:10px 16px;display:flex;gap:8px;overflow-x:auto;scrollbar-width:none}
        .tabs::-webkit-scrollbar{display:none}
        .tab{flex:none;min-height:48px;padding:0 20px;border-radius:12px;background:#1D4ED8;color:#fff;font-weight:700;font-size:17px;border:2px solid #60A5FA}
        .tab.on{background:#DBEAFE;color:#1E3A8A;border-color:#60A5FA}

        main{padding:16px 16px calc(28px + env(safe-area-inset-bottom));max-width:1200px;margin:0 auto}
        h2{font-size:15px;letter-spacing:.8px;text-transform:uppercase;color:#fff;margin:6px 0 10px;display:flex;align-items:center;gap:8px}
        h2:before{content:'';width:10px;height:22px;border-radius:4px;background:#DBEAFE;border:2px solid #fff}
        .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:14px;margin-bottom:22px}
        .quick{background:rgba(255,255,255,.75);-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);border:3px solid #2563EB;border-radius:22px;padding:14px 14px 4px;margin-bottom:22px}
        .quick h2{color:#1E3A8A}
        .quick .grid{margin-bottom:10px}
        .tile{position:relative;background:#fff;border:3px solid #93B4E8;border-radius:22px;padding:14px 8px 12px;display:flex;flex-direction:column;align-items:center;gap:8px;font-weight:800;font-size:20px;line-height:1.15;text-align:center;color:#1E3A8A;box-shadow:0 4px 0 #93B4E8;transition:transform .08s,box-shadow .08s}
        .tile img{width:104px;height:104px;object-fit:cover;border-radius:16px;background:#EFF6FF;pointer-events:none}
        .tile:active,.tile.on{transform:translateY(3px);box-shadow:0 1px 0 #60A5FA;border-color:#3B82F6;background:#DBEAFE}
        .tile .mine{position:absolute;top:6px;right:6px;font-size:10px;background:#2563EB;color:#fff;padding:2px 7px;border-radius:7px}
        .quick .tile{border-color:#2563EB;box-shadow:0 4px 0 #2563EB}
        .empty{background:#fff;border-radius:16px;padding:26px;text-align:center;font-size:18px}

        /* parent PIN dialog */
        dialog{border:none;border-radius:24px;padding:26px 24px;max-width:380px;width:calc(100% - 32px);box-shadow:0 24px 60px rgba(30,64,175,.4);background:rgba(255,255,255,.92);color:#1E3A8A}
        dialog::backdrop{background:rgba(30,58,138,.45);-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px)}
        dialog h3{font-size:22px;margin-bottom:4px}
        dialog p{color:#475569;margin-bottom:14px}
        .pin{width:100%;min-height:68px;font-size:34px;letter-spacing:18px;text-align:center;border:3px solid #93B4E8;border-radius:16px;font-weight:800;color:#1E3A8A;-webkit-user-select:text;user-select:text}
        .pin:focus{outline:none;border-color:#2563EB;box-shadow:0 0 0 4px rgba(255,199,44,.6)}
        .perr{color:#B3261E;font-weight:700;margin-top:10px}
        .row2{display:flex;gap:10px;margin-top:16px}
        .row2 .big{flex:1;min-height:56px;font-size:17px}
        .big.navy{background:#2563EB;color:#fff}
        .big.line{background:#fff;color:#1E40AF;border:3px solid #2563EB}

        .bubble{position:fixed;left:50%;bottom:calc(22px + env(safe-area-inset-bottom));transform:translateX(-50%);background:#1E40AF;color:#fff;border:3px solid #DBEAFE;font-weight:800;font-size:22px;padding:14px 26px;border-radius:18px;box-shadow:0 12px 30px rgba(0,0,0,.35);max-width:92%;text-align:center;z-index:20}
        .bubble[hidden]{display:none}
        @media (max-width:520px){.tile img{width:84px;height:84px}.grid{grid-template-columns:repeat(auto-fill,minmax(128px,1fr));gap:10px}.big.go{min-width:110px}}
        @media (prefers-reduced-motion:reduce){*{transition:none!important}}

        /* Child board: same light look as the rest of AESSS */
html body{background:#F4F7FB!important;color:#1F2A37!important}
html body .head{background:#fff!important;border-bottom:1px solid #E3E8EF!important;box-shadow:none!important;color:#1F2A37!important}
html body .me .av{background:#1E4799!important;color:#fff!important}
html body .me,html body .me span{color:#1F2A37!important}
html body .pill{background:#E8F5EE!important;color:#126B3E!important;border:1px solid #BFE3CF!important}
html body .pill.off{background:#F3F4F6!important;color:#4B5563!important;border-color:#E3E8EF!important}
html body .hb{background:#fff!important;color:#1E4799!important;border:2px solid #1E4799!important;border-radius:12px!important;box-shadow:none!important}
html body .hb:active{background:#EEF3FC!important}
html body .sent{background:#fff!important;border-bottom:1px solid #E3E8EF!important}
html body .chips{background:#F4F7FB!important;border:2px solid #CBD6EA!important;border-radius:14px!important;box-shadow:none!important;color:#1F2A37!important}
html body .chips .hint{color:#6B7785!important}
html body .chip{background:#fff!important;border:1.5px solid #1E4799!important;color:#1E4799!important}
html body .big{border-radius:14px!important;box-shadow:none!important;font-weight:700!important}
html body .big.go{background:#1E4799!important;color:#fff!important;border:2px solid #1E4799!important}
html body .big.go:active{transform:scale(.97)}
html body .big.mid,html body .big.line{background:#fff!important;color:#1E4799!important;border:2px solid #1E4799!important}
html body .big.navy{background:#1E4799!important;color:#fff!important}
html body .tabs{background:#fff!important;border-bottom:1px solid #E3E8EF!important}
html body .tab{background:#fff!important;color:#1E4799!important;border:2px solid #CBD6EA!important;border-radius:999px!important;box-shadow:none!important}
html body .tab.on{background:#1E4799!important;color:#fff!important;border-color:#1E4799!important}
html body h2{color:#1E4799!important;text-shadow:none!important}
html body h2:before{background:#1E4799!important;border:0!important}
html body .quick{background:#EAF1FB!important;border:2px solid #CBD6EA!important;border-radius:18px!important;box-shadow:none!important;-webkit-backdrop-filter:none!important;backdrop-filter:none!important}
html body .quick h2{color:#1E4799!important}
html body .tile{background:#fff!important;border:2px solid #E3E8EF!important;border-radius:16px!important;box-shadow:none!important;color:#1F2A37!important;-webkit-backdrop-filter:none!important;backdrop-filter:none!important}
html body .tile span{color:#1F2A37!important}
html body .tile img{background:#EEF3FC!important}
html body .tile:active,html body .tile.on{background:#EEF3FC!important;border-color:#1E4799!important}
html body .tile .mine{background:#E4ECF8!important;color:#1E4799!important}

    </style>
</head>
<body>
@php($icon = fn ($d) => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>')
<header class="head">
    <div class="me"><div class="av" aria-hidden="true">{{ mb_strtoupper(mb_substr($child->CFName, 0, 1)) }}</div><span>{{ __('Hi, :name', ['name' => $child->CFName]) }}</span></div>
    <div class="sp"></div>
    <span class="pill off" id="offline" hidden>{{ __('No internet. Taps are saved on this device.') }}</span>
    <button type="button" class="hb" id="install">{!! $icon('<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>') !!}{{ __('Install') }}</button>
    <button type="button" class="hb" id="parentBtn" aria-label="{{ __('Parent menu') }}">{!! $icon('<rect x="4" y="11" width="16" height="10" rx="3"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>') !!}{{ __('Parent') }}</button>
</header>

<section class="sent" aria-label="{{ __('My sentence') }}">
    <div class="chips" id="chips" aria-live="polite"><span class="hint" id="hint">{{ __('Tap pictures to make a sentence') }}</span></div>
    <div class="sbtns">
        <button type="button" class="big go" id="speakAll">{!! $icon('<path d="M11 5L6 9H3v6h3l5 4z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M18.5 5.5a9 9 0 0 1 0 13"/>') !!}{{ __('Say it') }}</button>
        <button type="button" class="big mid" id="undo" aria-label="{{ __('Remove last') }}">{!! $icon('<path d="M9 14L4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>') !!}</button>
        <button type="button" class="big mid" id="clear" aria-label="{{ __('Clear') }}">{!! $icon('<path d="M6 6l12 12M18 6L6 18"/>') !!}</button>
    </div>
</section>

<nav class="tabs" aria-label="{{ __('Categories') }}">
    <button type="button" class="tab on" data-cat="*">{{ __('All') }}</button>
    @foreach ($categories as $category)
        <button type="button" class="tab" data-cat="{{ $category }}">{{ __($category) }}</button>
    @endforeach
</nav>

<main>
    @if ($quick->isNotEmpty())
        <div class="quick" id="quickBox">
            <h2>{{ __('Quick needs') }}</h2>
            <div class="grid">
                @foreach ($quick as $card)
                    @include('communication.partials.kid-tile', ['card' => $card, 'urgent' => $urgent])
                @endforeach
            </div>
        </div>
    @endif

    @forelse ($categories as $category)
        @php($inCat = $cards->where('categoryName', $category))
        @if ($inCat->isNotEmpty())
            <section class="catbox" data-cat="{{ $category }}">
                <h2>{{ __($category) }}</h2>
                <div class="grid">
                    @foreach ($inCat as $card)
                        @include('communication.partials.kid-tile', ['card' => $card, 'urgent' => $urgent])
                    @endforeach
                </div>
            </section>
        @endif
    @empty
    @endforelse

    @if ($cards->isEmpty())
        <div class="empty">{{ __('No picture cards to show yet.') }}</div>
    @endif
</main>

<div id="bubble" class="bubble" hidden aria-live="polite"></div>

<dialog id="pinD" aria-labelledby="pinT">
    <form method="POST" action="{{ route('kid.exit', $token) }}" autocomplete="off">
        @csrf
        <h3 id="pinT">{{ __('Parent PIN') }}</h3>
        <p>{{ __('Ask a parent to enter the PIN to leave the board.') }}</p>
        <input class="pin" id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]*" maxlength="4" autocomplete="off" aria-label="{{ __('Parent PIN') }}" required>
        @error('pin')<div class="perr" role="alert">{{ $message }}</div>@enderror
        <div class="row2">
            <button type="button" class="big line" id="pinCancel">{{ __('Cancel') }}</button>
            <button type="submit" class="big navy">{{ __('Open') }}</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    const TOKEN = @json($token);
    const START = @json(route('kid.play', $token, false));
    const TAP = @json(route('kid.tap', $token));
    const LANG = {en: 'en-US', ms: 'ms-MY', zh: 'zh-CN'}[@json($locale)] || 'en-US';
    const QKEY = 'aesssKidQ:' + TOKEN;
    const bubble = document.getElementById('bubble');
    let hideTimer, voice = null;

    // ---------- speech
    function pickVoice() {
        if (!('speechSynthesis' in window)) return;
        const vs = speechSynthesis.getVoices();
        voice = vs.find(v => v.lang === LANG) || vs.find(v => v.lang.toLowerCase().startsWith(LANG.slice(0, 2))) || null;
    }
    pickVoice();
    if ('speechSynthesis' in window) speechSynthesis.onvoiceschanged = pickVoice;
    function say(text) {
        try {
            if (!('speechSynthesis' in window)) return;
            speechSynthesis.cancel();
            const u = new SpeechSynthesisUtterance(text);
            u.lang = LANG; u.rate = 0.9; u.volume = 1;
            if (voice) u.voice = voice;
            speechSynthesis.speak(u);
        } catch (e) {}
    }
    function toast(text) {
        bubble.textContent = text; bubble.hidden = false;
        clearTimeout(hideTimer);
        hideTimer = setTimeout(function () { bubble.hidden = true; }, 2600);
    }

    // ---------- save taps (kept on the device when offline, sent later)
    function getQ() { try { return JSON.parse(localStorage.getItem(QKEY) || '[]'); } catch (e) { return []; } }
    function setQ(q) { try { localStorage.setItem(QKEY, JSON.stringify(q.slice(-500))); } catch (e) {} }
    let flushing = false;
    async function flush() {
        if (flushing || !navigator.onLine) return;
        flushing = true;
        try {
            let q = getQ();
            while (q.length) {
                const item = q[0];
                let res;
                try {
                    res = await fetch(TAP, {method: 'POST', headers: {'Content-Type': 'application/json', 'Accept': 'application/json'}, body: JSON.stringify(item)});
                } catch (e) { break; }                       // still offline: try again later
                if (res.ok || res.status === 404 || res.status === 422) { q.shift(); setQ(q); }   // saved, or a card that no longer exists
                else break;                                  // server problem: keep it and retry later
            }
        } finally { flushing = false; }
    }
    function record(cardID) {
        const q = getQ(); q.push({cardID: cardID, at: new Date().toISOString()}); setQ(q);
        flush();
    }
    window.addEventListener('online', function () { setOffline(); flush(); });
    window.addEventListener('offline', setOffline);
    setInterval(flush, 60000);
    function setOffline() { document.getElementById('offline').hidden = navigator.onLine; }
    setOffline(); flush();

    // ---------- sentence bar
    const chipsBox = document.getElementById('chips');
    const hint = document.getElementById('hint');
    let words = [];
    function renderChips() {
        chipsBox.querySelectorAll('.chip').forEach(c => c.remove());
        words.forEach(function (w) {
            const c = document.createElement('span'); c.className = 'chip';
            if (w.img) { const i = document.createElement('img'); i.src = w.img; i.alt = ''; c.appendChild(i); }
            c.appendChild(document.createTextNode(w.name));
            chipsBox.appendChild(c);
        });
        hint.style.display = words.length ? 'none' : '';
    }
    document.getElementById('speakAll').addEventListener('click', function () {
        if (!words.length) { toast(@json(__('Tap pictures to make a sentence'))); return; }
        say(words.map(w => w.say).join('. '));
    });
    document.getElementById('undo').addEventListener('click', function () { words.pop(); renderChips(); });
    document.getElementById('clear').addEventListener('click', function () { words = []; renderChips(); });

    // ---------- tiles
    document.querySelectorAll('.tile').forEach(function (tile) {
        tile.addEventListener('click', function () {
            const text = tile.dataset.say;
            say(text);
            document.querySelectorAll('.tile.on').forEach(t => t.classList.remove('on'));
            tile.classList.add('on');
            setTimeout(function () { tile.classList.remove('on'); }, 600);
            toast(text);
            if (words.length < 8) { words.push({name: tile.dataset.name, say: text, img: tile.dataset.img}); renderChips(); }
            record(tile.dataset.card);
        });
    });

    // ---------- category tabs (no page load, so they work offline)
    document.querySelectorAll('.tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            const cat = tab.dataset.cat;
            document.querySelectorAll('.tab').forEach(t => t.classList.toggle('on', t === tab));
            document.querySelectorAll('.catbox').forEach(b => b.hidden = !(cat === '*' || b.dataset.cat === cat));
            const q = document.getElementById('quickBox'); if (q) q.hidden = cat !== '*';
            window.scrollTo({top: 0, behavior: 'smooth'});
        });
    });

    // ---------- parent PIN
    const dlg = document.getElementById('pinD'), pin = document.getElementById('pin');
    function openPin() { try { dlg.showModal(); } catch (e) { dlg.setAttribute('open', ''); } pin.value = ''; setTimeout(function () { pin.focus(); }, 50); }
    document.getElementById('parentBtn').addEventListener('click', openPin);
    document.getElementById('pinCancel').addEventListener('click', function () { dlg.close(); });
    pin.addEventListener('input', function () { pin.value = pin.value.replace(/\D/g, '').slice(0, 4); if (pin.value.length === 4) pin.form.requestSubmit ? pin.form.requestSubmit() : pin.form.submit(); });
    @if ($errors->has('pin') || session('askPin'))
    openPin();
    @endif

    // ---------- keep pictures and the page on the device (works without internet)
    if ('caches' in window) {
        const urls = Array.from(new Set(Array.from(document.images).map(i => i.src)));
        caches.open('aesss-kid-img-v1').then(function (c) { return Promise.allSettled(urls.map(u => c.match(u).then(h => h || c.add(u)))); }).catch(function () {});
    }
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register(@json(route('kid.sw', $token, false)), {scope: START}).catch(function () {});
    }

    // ---------- "Install" button (Android / Chrome). On iPhone, use Share > Add to Home Screen.
    let deferred = null;
    const inst = document.getElementById('install');
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); deferred = e; inst.style.display = 'inline-flex'; });
    inst.addEventListener('click', function () { if (!deferred) return; deferred.prompt(); deferred.userChoice.finally(function () { deferred = null; inst.style.display = 'none'; }); });
    window.addEventListener('appinstalled', function () { inst.style.display = 'none'; });
    document.addEventListener('contextmenu', function (e) { e.preventDefault(); });
})();
</script>
</body>
</html>
