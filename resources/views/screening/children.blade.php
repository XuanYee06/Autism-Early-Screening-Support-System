{{-- View Layer: ChildSelectionPage (P002, Figure 6.2.2.1) --}}
@extends('layouts.app')
@section('title', 'M-CHAT-R screening')

@section('content')
<h1>M-CHAT-R screening</h1>
<p class="sub">Choose the child you want to screen. The test is for children aged {{ $minAge }} to {{ $maxAge }} months.</p>

<div class="card">
    <h2>My children</h2>
    <table style="margin-top:8px">
        <thead><tr><th>Child</th><th>Age</th><th></th></tr></thead>
        <tbody>
        @foreach ($children as $child)
            @php($age = $child->getAgeInMonths())
            <tr>
                <td><b>{{ $child->Cname }}</b></td>
                <td>
                    {{ $age }} months
                    <div class="hint">{{ $child->screeningEligibilityText() }}</div>
                </td>
                <td style="text-align:right">
                    @if ($child->isEligibleForScreening())
                        <a class="btn sm" href="{{ route('screening.start', $child->childID) }}">Start test</a>
                    @else
                        <span class="btn sm sec" aria-disabled="true" style="opacity:.55;cursor:not-allowed">Not eligible</span>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="disc">M-CHAT-R results are early screening information only and are not a medical diagnosis.</p>
</div>
@endsection
