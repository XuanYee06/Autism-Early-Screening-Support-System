{{-- View Layer: AAC Board in Child Mode (P003, Figures 6.2.3.2–6.2.3.4) --}}
@extends('layouts.app')
@section('title', 'AAC Board')

@section('content')
<a href="{{ route('communication.index') }}">&larr; Back to child list</a>
<div class="row" style="margin-top:10px">
    <div>
        <h1>AAC Board</h1>
        <p class="sub" style="margin:0">{{ $child->Cname }} &middot; tap a picture to hear it</p>
    </div>
    <div style="display:flex;gap:8px">
        <a class="btn sm sec" href="{{ route('communication.history', $child->childID) }}">History</a>
        <a class="btn sm" href="{{ route('communication.upload', $child->childID) }}">Add picture card</a>
    </div>
</div>

<nav class="tabs" aria-label="Categories">
    <a href="{{ route('communication.board', $child->childID) }}" class="{{ $selected === null ? 'on' : '' }}">{{ __('All') }}</a>
    @foreach ($categories as $category)
        <a href="{{ route('communication.board', ['childID' => $child->childID, 'category' => $category]) }}"
           class="{{ $selected === $category ? 'on' : '' }}">{{ __($category) }}</a>
    @endforeach
</nav>

<div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:6px 0 14px">
    <label for="vol" style="font-weight:600">{{ __('Volume') }}</label>
    <input id="vol" type="range" min="0" max="100" step="5" value="100" style="width:160px;min-height:0;padding:0;border:0;background:transparent;accent-color:#1D4E9E;cursor:pointer" aria-label="Card volume">
    <span id="volNum" class="hint" style="margin:0;min-width:42px">100%</span>
    <label for="voice" style="font-weight:600">{{ __('Voice') }}</label>
    <select id="voice" style="max-width:240px" aria-label="Card voice"></select>
    <button type="button" id="testSound" class="btn sm sec">{{ __('Test sound') }}</button>
</div>

@if (collect($groups)->every(fn ($cards) => $cards->isEmpty()))
    <div class="alert e" role="status">{{ __('No picture cards to show yet.') }}
        <a href="{{ route('communication.upload', $child->childID) }}">{{ __('Add picture card') }}</a></div>
@endif

@foreach ($groups as $category => $cards)
    @if ($cards->isNotEmpty())
        <h2 class="cat">{{ __($category) }}</h2>
        <div class="aac">
            @foreach ($cards as $card)
                <button type="button" class="tile" data-card="{{ $card->cardID }}" data-say="{{ __($card->speechText) }}">
                    @if ($card->isCustom)<span class="mine">My card</span>@endif
                    <img src="{{ $card->imageURL }}" alt="">
                    <span>{{ __($card->cardName) }}</span>
                </button>
            @endforeach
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

    document.querySelectorAll('.tile').forEach(function (tile) {
        tile.addEventListener('click', function () {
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
