{{-- Score over time. $tests: screening tests, newest first. Optional $height. --}}
@php($chron = collect($tests)->reverse()->values())
@php([$lowMax, $mediumMax] = \App\Models\ScreeningTest::cutOffs())
@php($max = max(20, (int) $chron->max('totalScore')))
@php($W = 560) @php($H = $height ?? 120) @php($step = $W / max(1, $chron->count() - 1))
@php($y = fn ($v) => 10 + $H - $H * min($max, $v) / $max)
<svg viewBox="0 0 {{ $W + 50 }} {{ $H + 34 }}" width="100%" role="img" aria-label="{{ __('Score over time') }}" style="margin:4px 0 10px;display:block">
    <rect x="30" y="{{ $y($lowMax + 0.5) }}" width="{{ $W }}" height="{{ $y(0) - $y($lowMax + 0.5) }}" fill="#E3F4EA"/>
    <rect x="30" y="{{ $y($mediumMax + 0.5) }}" width="{{ $W }}" height="{{ $y($lowMax + 0.5) - $y($mediumMax + 0.5) }}" fill="#FFF1DB"/>
    <rect x="30" y="10" width="{{ $W }}" height="{{ $y($mediumMax + 0.5) - 10 }}" fill="#FDE3E1"/>
    <text x="26" y="{{ $y(0) + 4 }}" font-size="10" text-anchor="end" fill="#6B7785">0</text>
    <text x="26" y="{{ $y($lowMax + 0.5) + 4 }}" font-size="10" text-anchor="end" fill="#6B7785">{{ $lowMax }}</text>
    <text x="26" y="{{ $y($mediumMax + 0.5) + 4 }}" font-size="10" text-anchor="end" fill="#6B7785">{{ $mediumMax }}</text>
    <text x="26" y="14" font-size="10" text-anchor="end" fill="#6B7785">{{ $max }}</text>
    @if ($chron->count() > 1)
        <polyline fill="none" stroke="#1E4E9C" stroke-width="2.5" points="@foreach ($chron as $i => $t){{ 30 + $i * $step }},{{ $y($t->totalScore) }} @endforeach"/>
    @endif
    @foreach ($chron as $i => $t)
        @php($cx = $chron->count() > 1 ? 30 + $i * $step : 30 + $W / 2)
        <circle cx="{{ $cx }}" cy="{{ $y($t->totalScore) }}" r="5" fill="#1E4E9C" stroke="#fff" stroke-width="2"><title>{{ $t->dateTaken->format('d M Y') }}: {{ $t->totalScore }}</title></circle>
        <text x="{{ $cx }}" y="{{ $y($t->totalScore) - 9 }}" font-size="11" font-weight="bold" text-anchor="middle" fill="#1f2a37">{{ $t->totalScore }}</text>
        <text x="{{ $cx }}" y="{{ $H + 28 }}" font-size="10" text-anchor="middle" fill="#6B7785">{{ $t->dateTaken->format('d/m/y') }}</text>
    @endforeach
</svg>
