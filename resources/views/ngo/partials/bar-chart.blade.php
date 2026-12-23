{{-- Stacked bar chart (low / medium / high) of screenings per period. $series from ReportDA::series(). --}}
@php
    $series = $series ?? [];
    // Whole-number axis: a step of 1, 2, 5, 10 ... and four or five gridlines.
    $peak = max(1, collect($series)->max('total') ?? 0);
    $step = collect([1, 2, 5, 10, 20, 50, 100, 200, 500])->first(fn ($s) => $peak / $s <= 5) ?? 1000;
    $ticks = (int) ceil($peak / $step);
    $max = $ticks * $step;
    $n = max(1, count($series));
    $W = 640; $H = 160; $top = 22; $slot = $W / $n; $bw = min(46, $slot * 0.55);
    $colors = ['LOW' => '#1F7A4A', 'MEDIUM' => '#C27C0E', 'HIGH' => '#B8322A'];
@endphp
 <svg viewBox="0 0 {{ $W + 30 }} {{ $H + $top + 46 }}" width="100%" role="img" aria-label="{{ __('Screenings per period') }}" style="margin-top:8px">
    @for ($g = 0; $g <= $ticks; $g++)
        @php($gy = $top + $H - $H * $g / $ticks)
        <line x1="28" x2="{{ $W + 28 }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="#EEF1F4"/>
        <text x="22" y="{{ $gy + 4 }}" font-size="10" text-anchor="end" fill="#8A94A0">{{ round($max * $g / $ticks) }}</text>
    @endfor
    @foreach ($series as $i => $b)
        @php($x = 28 + $i * $slot + ($slot - $bw) / 2)
        @php($y = $top + $H)
        @foreach (['LOW', 'MEDIUM', 'HIGH'] as $level)
            @php($h = $b[$level] / $max * $H)
            @if ($h > 0)
                @php($y -= $h)
                <rect x="{{ $x }}" y="{{ $y }}" width="{{ $bw }}" height="{{ $h }}" fill="{{ $colors[$level] }}" rx="2"><title>{{ $b['longLabel'] }}: {{ $b[$level] }} {{ strtolower($level) }}</title></rect>
            @endif
        @endforeach
        @if ($b['total'] > 0)<text x="{{ $x + $bw / 2 }}" y="{{ $y - 5 }}" font-size="11" font-weight="bold" text-anchor="middle" fill="#1f2a37">{{ $b['total'] }}</text>@endif
        <text x="{{ $x + $bw / 2 }}" y="{{ $top + $H + 16 }}" font-size="10" text-anchor="middle" fill="#6B7785">{{ $b['label'] }}</text>
    @endforeach
    @foreach (['LOW' => __('Low'), 'MEDIUM' => __('Medium'), 'HIGH' => __('High')] as $level => $lbl)
        <rect x="{{ 28 + $loop->index * 80 }}" y="{{ $top + $H + 28 }}" width="10" height="10" fill="{{ $colors[$level] }}" rx="2"/>
        <text x="{{ 42 + $loop->index * 80 }}" y="{{ $top + $H + 37 }}" font-size="11" fill="#4A5563">{{ $lbl }}</text>
    @endforeach
</svg>
