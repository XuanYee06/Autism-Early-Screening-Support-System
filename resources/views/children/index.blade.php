{{-- View Layer: ChildProfilePage – list (UC02) --}}
@extends('layouts.app')
@section('title', 'My Children')

@section('content')
<div class="row">
    <div>
        <h1>My Children</h1>
        <p class="sub">Profiles follow the JKM BPPOKU (Pindaan 2019) Bahagian A format.</p>
    </div>
    <a class="btn" href="{{ route('children.create') }}">+ Add child profile</a>
</div>

@if (session('eligibility'))
    <div class="alert {{ session('eligibility.eligible') ? 'ok' : 'e' }}" role="status">{{ session('eligibility.text') }}</div>
@endif

<div class="card">
    @if ($children->isEmpty())
        <p class="sub" style="margin:0">No child profiles yet.</p>
    @else
        <table>
            <thead><tr><th>Name</th><th>IC / MyKid No.</th><th>Date of birth</th><th>Gender</th><th>Relationship</th><th>Screening</th><th></th></tr></thead>
            <tbody>
            @foreach ($children as $child)
                <tr>
                    <td><b>{{ $child->Cname }}</b></td>
                    <td>{{ $child->childIC }}</td>
                    <td>{{ $child->DOB->format('d M Y') }}</td>
                    <td>{{ $child->gender }}</td>
                    <td>{{ $child->relationship }}</td>
                    <td>
                        @if ($child->isEligibleForScreening())
                            <span class="badge risk-low">Eligible</span>
                        @else
                            <span class="badge risk-high">Not eligible</span>
                        @endif
                        <div class="hint">{{ $child->getAgeInMonths() }} months &middot; {{ $child->screeningEligibilityText() }}</div>
                    </td>
                    <td style="white-space:nowrap">
                        <a href="{{ route('children.edit', $child->childID) }}">Edit</a>
                        <form method="POST" action="{{ route('children.destroy', $child->childID) }}" style="display:inline;margin-left:12px"
                              onsubmit="return confirm('Delete this child profile? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="linkbtn danger">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
