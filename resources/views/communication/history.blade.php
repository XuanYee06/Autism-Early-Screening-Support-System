{{-- View Layer: Communication History (P003, Figure 6.2.3.8) --}}
@extends('layouts.app')
@section('title', __('Communication History'))

@section('content')
<a href="{{ route('communication.index') }}">&larr; {{ __('Back to child list') }}</a>
<h1 style="text-align:center;margin-top:10px">{{ __('Communication History') }}</h1>
<p class="sub" style="text-align:center">{{ $child->Cname }} &middot; {{ __('the pictures that were tapped') }}</p>

<form method="GET" action="{{ route('communication.history', $child->childID) }}" style="display:flex;gap:10px;justify-content:center;align-items:flex-end">
    <div>
        <label for="date" style="margin-top:0">{{ __('Date') }}</label>
        <input id="date" type="date" name="date" value="{{ $date }}" max="{{ now()->toDateString() }}" style="width:auto">
    </div>
    <button class="btn" type="submit">{{ __('Show') }}</button>
</form>

<div class="card" style="margin-top:18px">
    @if ($error)
        <div class="alert e" role="alert" style="margin:0">{{ $error }}</div>
    @elseif ($logs->isEmpty())
        <p class="sub" style="margin:0">{{ __(\App\Http\Controllers\CommunicationController::NO_LOGS) }}</p>
    @else
        <p class="sub">{{ $logs->count() }} {{ __(':v1 on :v2', ['v1' => $logs->count() === 1 ? 'tap' : 'taps', 'v2' => \Illuminate\Support\Carbon::parse($date)->format('d M Y')]) }}</p>
        <table>
            <thead><tr><th>{{ __('Time') }}</th><th>{{ __('Card') }}</th><th>{{ __('Category') }}</th></tr></thead>
            <tbody>
            @foreach ($logs as $log)
                <tr>
                    <td>{{ $log->clickTimestamp->format('h:i:s A') }}</td>
                    <td><b>{{ $log->cardName }}</b></td>
                    <td><span class="chip">{{ $log->categoryName }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
