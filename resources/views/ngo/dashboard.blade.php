{{-- View Layer: NGO Dashboard (P004, Figure 6.2.4.3) --}}
@extends('layouts.app')
@section('title', 'NGO Dashboard')
@section('main_class', 'narrow')

@section('content')
<h1 style="text-align:center">NGO Dashboard</h1>
<p class="sub" style="text-align:center">Welcome, <b>{{ $authUser->Sname }}</b> &middot; Staff No: <b>{{ $authUser->staffNo }}</b></p>
<p class="sub" style="text-align:center">Choose what you would like to view.</p>

<div class="card" style="text-align:center;max-width:260px;margin:0 auto">
    <div class="icon-circle" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 20V11M12 20V5M18 20v-6"/></svg>
    </div>
    <h2 style="margin:10px 0 2px">Analytics</h2>
    <p class="sub" style="font-size:13px">View screening statistics</p>
    <a class="btn block" style="margin-top:0" href="{{ route('ngo.statistics') }}">View statistics</a>
</div>
@endsection
