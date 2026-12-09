{{-- View Layer: Communication child list (P003, Figure 6.2.3.1) --}}
@extends('layouts.app')
@section('title', 'Communication board')

@section('content')
<h1>Communication board</h1>
<p class="sub">Choose the child who will use the picture board.</p>

<div class="card">
    <h2>My children</h2>
    <table style="margin-top:8px">
        <thead><tr><th>Child</th><th>Age</th><th></th></tr></thead>
        <tbody>
        @foreach ($children as $child)
            <tr>
                <td><b>{{ $child->childName }}</b></td>
                <td>{{ $child->getAgeInMonths() }} months</td>
                <td style="text-align:right;white-space:nowrap">
                    <a class="btn sm sec" href="{{ route('communication.history', $child->childID) }}">View history</a>
                    <a class="btn sm" href="{{ route('communication.board', $child->childID) }}">Open board</a>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <p class="disc">The communication board is a support tool for everyday communication and does not replace professional therapy.</p>
</div>
@endsection
