{{-- Parent: my custom picture cards – edit and remove --}}
@extends('layouts.app')
@section('title', __('My picture cards'))

@section('content')
<a href="{{ route('communication.board', $child->childID) }}">&larr; {{ __('Back to board') }}</a>
<div class="page-head" style="margin-top:10px">
    <div>
        <h1>{{ __('My picture cards') }}</h1>
        <p class="sub">{{ __('Cards you uploaded. Edit them, or remove the ones you no longer need.') }}</p>
    </div>
    <a class="btn" href="{{ route('communication.upload', $child->childID) }}">{{ __('Add picture card') }}</a>
</div>

<div class="card">
    @if ($cards->isEmpty())
        <div class="empty"><p><b>{{ __('You have not uploaded any cards yet.') }}</b></p>
            <p class="small">{{ __('Add photos of family members, favourite toys or places so your child can use them on the board.') }}</p></div>
    @else
        <table>
            <thead><tr><th></th><th>{{ __('Card') }}</th><th>{{ __('Category') }}</th><th>{{ __('Says') }}</th><th>{{ __('Shown on') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($cards as $card)
                <tr>
                    <td style="width:70px"><img src="{{ $card->imageURL }}" alt="" style="width:56px;height:56px;object-fit:cover;border-radius:10px;border:1px solid #E3E8EF"></td>
                    <td><b>{{ $card->cardName }}</b></td>
                    <td>{{ __($card->categoryName) }}</td>
                    <td class="muted small">“{{ $card->speechText }}”</td>
                    <td>@if ($card->childID)<span class="chip">{{ $children[$card->childID]->CFName ?? __('One child') }}</span>@else<span class="pill">{{ __('All my children') }}</span>@endif</td>
                    <td style="text-align:right;white-space:nowrap">
                        <a class="btn sm sec" href="{{ route('communication.cards.edit', [$child->childID, $card->cardID]) }}">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('communication.cards.destroy', [$child->childID, $card->cardID]) }}" style="display:inline"
                              onsubmit="return confirm('{{ __('Remove this card from all boards? Past history will still show it.') }}');">
                            @csrf @method('DELETE')
                            <button class="linkbtn danger" type="submit" style="margin-left:8px">{{ __('Remove') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
