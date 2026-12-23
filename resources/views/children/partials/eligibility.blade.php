{{-- Screening eligibility indicator. $child; $compact = true for a single pill. --}}
@php($status = $child->screeningStatus())
@php($today = now()->startOfDay())
@if ($status === 'eligible')
    @php($days = (int) $today->diffInDays($child->screeningEndDate()->startOfDay()))
    <span class="elig ok" title="{{ $child->screeningEligibilityText() }}"><i></i>{{ __('Eligible now') }}@unless ($compact ?? false) &middot; {{ __(':days days left', ['days' => $days]) }}@endunless</span>
    @unless ($compact ?? false)<div class="hint">{{ __('Can be screened until :date', ['date' => $child->screeningEndDate()->format('d M Y')]) }}</div>@endunless
@elseif ($status === 'too_young')
    @php($days = (int) $today->diffInDays($child->screeningStartDate()->startOfDay()))
    <span class="elig wait" title="{{ $child->screeningEligibilityText() }}"><i></i>{{ __('Not yet') }}@unless ($compact ?? false) &middot; {{ __('in :days days', ['days' => $days]) }}@endunless</span>
    @unless ($compact ?? false)<div class="hint">{{ __('Can be screened from :date (:min months old)', ['date' => $child->screeningStartDate()->format('d M Y'), 'min' => config('aesss.mchat_min_months')]) }}</div>@endunless
@else
    <span class="elig no" title="{{ $child->screeningEligibilityText() }}"><i></i>{{ __('Past screening age') }}</span>
    @unless ($compact ?? false)<div class="hint">{{ __('The M-CHAT-R is for children aged :min to :max months.', ['min' => config('aesss.mchat_min_months'), 'max' => config('aesss.mchat_max_months')]) }}</div>@endunless
@endif
