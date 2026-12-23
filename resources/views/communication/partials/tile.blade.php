{{-- One AAC card. In personalise mode it shows a favourite star and a hide/show eye. --}}
<div class="tile-wrap {{ $card->isHidden ? 'is-hidden' : '' }}" data-id="{{ $card->cardID }}">
    <button type="button" class="tile" data-card="{{ $card->cardID }}" data-say="{{ __($card->speechText) }}">
        @if ($card->isCustom)<span class="mine">{{ $card->childID ? __('Only for this child') : __('My card') }}</span>@endif
        <img src="{{ $card->imageURL }}" alt="">
        <span>{{ __($card->cardName) }}</span>
        @if ($extra)<small class="taps">{{ $extra }}</small>@endif
    </button>
    <button type="button" class="tile-ctl fav {{ $card->isFavourite ? 'on' : '' }}" data-fav="{{ $card->cardID }}" aria-pressed="{{ $card->isFavourite ? 'true' : 'false' }}" title="{{ __('Favourite') }}" aria-label="{{ __('Favourite') }}: {{ __($card->cardName) }}">{!! $card->isFavourite ? '&#9733;' : '&#9734;' !!}</button>
    <button type="button" class="tile-ctl eye" data-hide="{{ $card->cardID }}" aria-pressed="{{ $card->isHidden ? 'true' : 'false' }}" title="{{ __('Hide or show on this board') }}" aria-label="{{ __('Hide or show on this board') }}: {{ __($card->cardName) }}"><svg viewBox="0 0 24 24"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
</div>
