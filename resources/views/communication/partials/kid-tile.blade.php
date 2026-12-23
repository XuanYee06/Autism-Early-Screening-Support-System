{{-- One big picture card in Child Mode. data-cat is read by the category tabs. --}}
<button type="button" class="tile" data-card="{{ $card->cardID }}" data-say="{{ __($card->speechText) }}" data-name="{{ __($card->cardName) }}" data-img="{{ $card->imageURL }}">
    @if ($card->isCustom)<span class="mine">{{ __('My card') }}</span>@endif
    <img src="{{ $card->imageURL }}" alt="" draggable="false">
    <span>{{ __($card->cardName) }}</span>
</button>
