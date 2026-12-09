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
                <td><b>{{ $child->childName }}</b></td>
                <td>
                    {{ $age }} months
                    @if ($age < $minAge || $age > $maxAge)
                        <div class="hint">Outside the {{ $minAge }} to {{ $maxAge }} month range</div>
                    @endif
                </td>
                <td style="text-align:right"><a class="btn sm" href="{{ route('screening.start', $child->childID) }}">Start test</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="disc">M-CHAT-R results are early screening information only and are not a medical diagnosis.</p>
</div>
@endsection
