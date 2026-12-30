{{-- View Layer: ChildProfilePage – list (UC02) --}}
@extends('layouts.app')
@section('title', __('My Children'))

@section('content')
<div class="row">
    <div>
        <h1>{{ __('My Children') }}</h1>

    </div>
    <a class="btn" href="{{ route('children.create') }}">{{ __('+ Add child profile') }}</a>
</div>

@if (session('eligibility'))
    <div class="alert {{ session('eligibility.eligible') ? 'ok' : 'e' }}" role="status">{{ session('eligibility.text') }}</div>
@endif

<div class="card">
    @if ($children->isEmpty())
        <p class="sub" style="margin:0">{{ __('No child profiles yet.') }}</p>
    @else
        <table>
            <thead><tr><th>{{ __('Name') }}</th><th>{{ __('IC / MyKid No.') }}</th><th>{{ __('Date of birth') }}</th><th>{{ __('Gender') }}</th><th>{{ __('Relationship') }}</th><th>{{ __('Screening') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($children as $child)
                <tr>
                    <td><b>{{ $child->Cname }}</b></td>
                    <td>{{ $child->childIC }}</td>
                    <td>{{ $child->DOB->format('d M Y') }}</td>
                    <td>{{ __((string) $child->gender) }}</td>
                    <td>{{ __((string) $child->relationship) }}</td>
                    <td>
                        @if ($child->isEligibleForScreening())
                            <span class="badge risk-low">{{ __('Eligible') }}</span>
                        @else
                            <span class="badge risk-high">{{ __('Not eligible') }}</span>
                        @endif
                        <div class="hint">{{ __(':v1 months', ['v1' => $child->getAgeInMonths()]) }} &middot; {{ $child->screeningEligibilityText() }}</div>
                    </td>
                    <td style="white-space:nowrap">
                        <a href="{{ route('children.edit', $child->childID) }}">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('children.destroy', $child->childID) }}" style="display:inline;margin-left:12px"
                              onsubmit="return confirm('Delete this child profile? This cannot be undone.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="linkbtn danger">{{ __('Delete') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
