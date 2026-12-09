{{-- View Layer: AAC Board in Child Mode (P003, Figures 6.2.3.2–6.2.3.4) --}}
@extends('layouts.app')
@section('title', 'AAC Board')

@section('content')
<a href="{{ route('communication.index') }}">&larr; Back to child list</a>
<div class="row" style="margin-top:10px">
    <div>
        <h1>AAC Board</h1>
        <p class="sub" style="margin:0">{{ $child->childName }} &middot; tap a picture to hear it</p>
    </div>
    <div style="display:flex;gap:8px">
        <a class="btn sm sec" href="{{ route('communication.history', $child->childID) }}">History</a>
        <a class="btn sm" href="{{ route('communication.upload', $child->childID) }}">Add picture card</a>
    </div>
</div>

<nav class="tabs" aria-label="Categories">
    <a href="{{ route('communication.board', $child->childID) }}" class="{{ $selected === null ? 'on' : '' }}">All</a>
    @foreach ($categories as $category)
        <a href="{{ route('communication.board', ['childID' => $child->childID, 'category' => $category]) }}"
           class="{{ $selected === $category ? 'on' : '' }}">{{ $category }}</a>
    @endforeach
</nav>

@foreach ($groups as $category => $cards)
    @if ($cards->isNotEmpty())
        <h2 class="cat">{{ $category }}</h2>
        <div class="aac">
            @foreach ($cards as $card)
                <button type="button" class="tile" data-card="{{ $card->cardID }}" data-say="{{ $card->speechText }}">
                    @if ($card->isCustom)<span class="mine">My card</span>@endif
                    <img src="{{ $card->imageURL }}" alt="">
                    <span>{{ $card->cardName }}</span>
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

    // Table 4.13 playAudio(): speak the card's text with the Web Speech API.
    function playAudio(text) {
        try {
            if (!('speechSynthesis' in window)) return false;
            window.speechSynthesis.cancel();
            const u = new SpeechSynthesisUtterance(text);
            u.rate = 0.9;
            window.speechSynthesis.speak(u);
            return true;
        } catch (e) {
            return false;
        }
    }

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
