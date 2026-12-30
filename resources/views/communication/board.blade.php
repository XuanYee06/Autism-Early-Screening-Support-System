{{-- View Layer: AAC Board in Child Mode (P003, Figures 6.2.3.2–6.2.3.4) --}}
@extends('layouts.app')
@section('title', __('AAC Board'))

@section('content')
<a href="{{ route('communication.index') }}">&larr; {{ __('Back to child list') }}</a>
<div class="row" style="margin-top:10px">
    <div>
        <h1>{{ __(':name\'s board', ['name' => $child->CFName]) }}</h1>
        <p class="sub" style="margin:0">{{ $child->Cname }} &middot; <span data-mode-text>{{ __('tap a picture to hear it') }}</span></p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn sm" href="{{ route('kid.settings', $child->childID) }}">{{ __('Child Mode') }}</a>
        <button type="button" class="btn sm ghost" id="editToggle" aria-pressed="false">{{ __('Personalise board') }}</button>
        <a class="btn sm sec" href="{{ route('communication.cards', $child->childID) }}">{{ __('My picture cards') }}</a>
        <a class="btn sm sec" href="{{ route('communication.history', $child->childID) }}">{{ __('History') }}</a>
        <a class="btn sm sec" href="{{ route('communication.upload', $child->childID) }}">{{ __('Add picture card') }}</a>
    </div>
</div>

<div class="alert w edit-hint" hidden>{{ __('Personalise mode: tap ☆ to add a card to favourites, and the eye to hide or show it on :name\'s board. Hidden cards look faded here and are not shown to your child.', ['name' => $child->CFName]) }}
    @if (($hiddenCount ?? 0) > 0) <b>{{ __(':count hidden', ['count' => $hiddenCount]) }}</b>@endif
    <button type="button" class="btn sm" style="margin-left:8px" id="editDone">{{ __('Done') }}</button></div>

<nav class="tabs" aria-label="{{ __('Categories') }}">
    <a href="{{ route('communication.board', $child->childID) }}" class="{{ $selected === null ? 'on' : '' }}">{{ __('All') }}</a>
    <a href="{{ route('communication.board', ['childID' => $child->childID, 'category' => 'favourites']) }}" class="{{ $selected === 'favourites' ? 'on' : '' }}">&#9733; {{ __('Favourites') }}</a>
    @foreach ($categories as $category)
        <a href="{{ route('communication.board', ['childID' => $child->childID, 'category' => $category]) }}"
           class="{{ $selected === $category ? 'on' : '' }}">{{ __($category) }}</a>
    @endforeach
</nav>

<div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:6px 0 14px">
    <label for="vol" style="font-weight:600">{{ __('Volume') }}</label>
    <input id="vol" type="range" min="0" max="100" step="5" value="100" style="width:160px;min-height:0;padding:0;border:0;background:transparent;accent-color:#1D4E9E;cursor:pointer" aria-label="{{ __('Card volume') }}">
    <span id="volNum" class="hint" style="margin:0;min-width:42px">100%</span>
    <label for="voice" style="font-weight:600">{{ __('Voice') }}</label>
    <select id="voice" style="max-width:240px" aria-label="{{ __('Card voice') }}"></select>
    <button type="button" id="testSound" class="btn sm sec">{{ __('Test sound') }}</button>
</div>

@php($favourites = $favourites ?? collect())
@php($frequent = $frequent ?? collect())
@php($tile = function ($card, $extra = null) {
    return view('communication.partials.tile', ['card' => $card, 'extra' => $extra])->render();
})

@if ($selected === null || $selected === 'favourites')
    <h2 class="cat">&#9733; {{ __('Favourites') }}</h2>
    @if ($favourites->isEmpty())
        <p class="muted small" style="margin-bottom:10px">{{ __('No favourites yet. Tap "Personalise board" and then ☆ on the cards :name uses most.', ['name' => $child->CFName]) }}</p>
    @else
        <div class="aac">@foreach ($favourites as $card){!! $tile($card) !!}@endforeach</div>
    @endif
@endif

@if ($selected === null && $frequent->isNotEmpty())
    <h2 class="cat">{{ __('Frequently used') }} <span class="muted small" style="font-weight:normal">&middot; {{ __('last 30 days') }}</span></h2>
    <div class="aac">@foreach ($frequent as $card){!! $tile($card, $card->taps === 1 ? __('1 tap') : __(':count taps', ['count' => $card->taps])) !!}@endforeach</div>
@endif

@if ($selected !== 'favourites' && collect($groups)->every(fn ($cards) => $cards->isEmpty()))
    <div class="alert e" role="status">{{ __('No picture cards to show yet.') }}
        <a href="{{ route('communication.upload', $child->childID) }}">{{ __('Add picture card') }}</a></div>
@endif

@foreach ($groups as $category => $cards)
    @if ($cards->isNotEmpty())
        <h2 class="cat">{{ __($category) }}</h2>
        <div class="aac">
            @foreach ($cards as $card){!! $tile($card) !!}@endforeach
        </div>
    @endif
@endforeach

<div id="bubble" class="bubble" hidden aria-live="polite"></div>

<script>
(function () {
    const tapUrl = @json(route('communication.tap', $child->childID));
    const csrf = @json(csrf_token());
    const bubble = document.getElementById('bubble');
    let hideTimer;

    // Volume and voice are remembered in this browser.
    const volInput = document.getElementById('vol');
    const volNum = document.getElementById('volNum');
    const voiceSel = document.getElementById('voice');
    let settings = {volume: 1, voice: ''};
    try { settings = Object.assign(settings, JSON.parse(localStorage.getItem('aacSound') || '{}')); } catch (e) {}
    function saveSettings() { try { localStorage.setItem('aacSound', JSON.stringify(settings)); } catch (e) {} }

    volInput.value = Math.round(settings.volume * 100);
    volNum.textContent = volInput.value + '%';

    const speechLang = @json(app()->getLocale());
    const langTag = {en: 'en-US', ms: 'ms-MY', zh: 'zh-CN'}[speechLang] || 'en-US';

    function loadVoices() {
        if (!('speechSynthesis' in window)) { voiceSel.disabled = true; return; }
        const voices = window.speechSynthesis.getVoices();
        if (!voices.length) return;
        const matches = v => v.lang.toLowerCase().startsWith(speechLang);
        const sorted = voices.slice().sort(function (a, b) {
            return (matches(b) - matches(a)) || a.name.localeCompare(b.name);
        });
        voiceSel.innerHTML = '';
        sorted.forEach(function (v) {
            const o = document.createElement('option');
            o.value = v.name;
            o.textContent = v.name + ' (' + v.lang + ')';
            voiceSel.appendChild(o);
        });
        const saved = sorted.find(v => v.name === settings.voice);
        voiceSel.value = (saved && matches(saved)) ? saved.name : sorted[0].name;
    }
    loadVoices();
    if ('speechSynthesis' in window) window.speechSynthesis.onvoiceschanged = loadVoices;

    // Table 4.13 playAudio(): speak the card's text with the Web Speech API.
    function playAudio(text) {
        try {
            if (!('speechSynthesis' in window)) return false;
            window.speechSynthesis.cancel();
            const u = new SpeechSynthesisUtterance(text);
            u.rate = 0.9;
            u.lang = langTag;
            u.volume = settings.volume;            // 0 to 1; 1 is the loudest the browser allows
            const v = window.speechSynthesis.getVoices().find(x => x.name === voiceSel.value);
            if (v) { u.voice = v; u.lang = v.lang; }
            window.speechSynthesis.speak(u);
            return true;
        } catch (e) {
            return false;
        }
    }

    volInput.addEventListener('input', function () {
        settings.volume = volInput.value / 100;
        volNum.textContent = volInput.value + '%';
        saveSettings();
    });
    voiceSel.addEventListener('change', function () {
        settings.voice = voiceSel.value;
        saveSettings();
        playAudio('Hello');
    });
    document.getElementById('testSound').addEventListener('click', function () {
        playAudio('Hello, can you hear me?');
    });

    // ---- Personalise mode: favourites and hidden cards (saved per child)
    const favUrl = @json(route('communication.favourite', [$child->childID, 987654321]));
    const hideUrl = @json(route('communication.hide', [$child->childID, 987654321]));
    let editing = false, changed = false;
    function setEditing(on) {
        editing = on;
        document.body.classList.toggle('aac-editing', on);
        document.querySelector('.edit-hint').hidden = !on;
        document.getElementById('editToggle').setAttribute('aria-pressed', on ? 'true' : 'false');
        document.getElementById('editToggle').textContent = on ? @json(__('Done')) : @json(__('Personalise board'));
        if (!on && changed) location.reload();   // refresh the Favourites / Frequently used rows
    }
    document.getElementById('editToggle').addEventListener('click', () => setEditing(!editing));
    document.getElementById('editDone').addEventListener('click', () => setEditing(false));

    function post(url, cardID) {
        return fetch(url.replace('987654321', cardID), {
            method: 'POST',
            headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
            credentials: 'same-origin'
        }).then(r => r.ok ? r.json() : Promise.reject(r));
    }
    document.querySelectorAll('[data-fav]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            const id = btn.dataset.fav;
            post(favUrl, id).then(function (res) {
                changed = true;
                document.querySelectorAll('[data-fav="' + id + '"]').forEach(function (b) {
                    b.classList.toggle('on', res.isFavourite);
                    b.innerHTML = res.isFavourite ? '&#9733;' : '&#9734;';
                    b.setAttribute('aria-pressed', res.isFavourite ? 'true' : 'false');
                });
            }).catch(() => alert(@json(__('The change could not be saved. Please try again.'))));
        });
    });
    document.querySelectorAll('[data-hide]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            const id = btn.dataset.hide;
            post(hideUrl, id).then(function (res) {
                changed = true;
                document.querySelectorAll('.tile-wrap[data-id="' + id + '"]').forEach(w => w.classList.toggle('is-hidden', res.isHidden));
                document.querySelectorAll('[data-hide="' + id + '"]').forEach(b => b.setAttribute('aria-pressed', res.isHidden ? 'true' : 'false'));
            }).catch(() => alert(@json(__('The change could not be saved. Please try again.'))));
        });
    });

    document.querySelectorAll('.tile').forEach(function (tile) {
        tile.addEventListener('click', function () {
            if (editing) { tile.closest('.tile-wrap').querySelector('[data-fav]').click(); return; }
            const text = tile.dataset.say;
            playAudio(text);                       // US005 E1: if audio fails, the highlight below still confirms the tap

            document.querySelectorAll('.tile.on').forEach(t => t.classList.remove('on'));
            tile.classList.add('on');
            bubble.textContent = text;
            bubble.hidden = false;
            clearTimeout(hideTimer);
            hideTimer = setTimeout(() => { bubble.hidden = true; tile.classList.remove('on'); }, 2500);

            // Record the tap (tapCard → recordClick → CommunicationLogDA.createLogEntry).
            fetch(tapUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
                body: JSON.stringify({cardID: tile.dataset.card}),
                credentials: 'same-origin'
            }).catch(function () {});
        });
    });
})();
</script>
@endsection
