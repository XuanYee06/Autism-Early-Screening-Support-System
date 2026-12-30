{{-- View Layer: ChildSelectionPage (P002, Figure 6.2.2.1) --}}
@extends('layouts.app')
@section('title', __('M-CHAT-R screening'))

@section('content')
<h1>{{ __('M-CHAT-R screening') }}</h1>
<p class="sub">{{ __('Choose the child you want to screen. The test is for children aged :v1 to :v2 months.', ['v1' => $minAge, 'v2' => $maxAge]) }}</p>

<div class="card">
    <h2>{{ __('My children') }}</h2>
    <table style="margin-top:8px">
        <thead><tr><th>{{ __('Child') }}</th><th>{{ __('Age') }}</th><th></th></tr></thead>
        <tbody>
        @foreach ($children as $child)
            @php($age = $child->getAgeInMonths())
            <tr>
                <td><b>{{ $child->Cname }}</b></td>
                <td>
                    {{ __(':v1 months', ['v1' => $age]) }}
                    <div class="hint">{{ $child->screeningEligibilityText() }}</div>
                </td>
                <td style="text-align:right">
                    @if ($child->isEligibleForScreening())
                        <a class="btn sm" href="{{ route('screening.start', $child->childID) }}">{{ __('Start test') }}</a>
                    @else
                        <span class="btn sm sec" aria-disabled="true" style="opacity:.55;cursor:not-allowed">{{ __('Not eligible') }}</span>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="disc">{{ __('M-CHAT-R results are early screening information only and are not a medical diagnosis.') }}</p>
</div>
@endsection
