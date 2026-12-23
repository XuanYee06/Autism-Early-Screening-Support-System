{{-- Plain-language explanation of a screening result. Needs $test and $risk; $child optional. --}}
@php([$lowMax, $mediumMax] = \App\Models\ScreeningTest::cutOffs())
@php($total = max(20, (int) ($test->getQuestionCount() ?: 20)))
@php($score = (int) $test->totalScore)
@php($name = $child?->CFName ?: __('your child'))
@php($flagged = collect($test->answerRows())->where('isAtRisk', true))
@php($pct = fn ($v) => round(100 * $v / $total, 2))
<div class="card explain">
    <h2>{{ __('Understanding this result') }}</h2>

    {{-- Where the score sits on the scale --}}
    <div class="scale" role="img" aria-label="{{ __('Score :score on a scale from 0 to :total', ['score' => $score, 'total' => $total]) }}">
        <div class="scale-bar">
            <span class="z low" style="width:{{ $pct($lowMax + 1) }}%"></span>
            <span class="z medium" style="width:{{ $pct($mediumMax - $lowMax) }}%"></span>
            <span class="z high" style="width:{{ 100 - $pct($mediumMax + 1) }}%"></span>
            <span class="marker" style="left:{{ min(100, $pct($score + 0.5)) }}%"><b>{{ $score }}</b></span>
        </div>
        <div class="scale-legend">
            <span style="width:{{ $pct($lowMax + 1) }}%">{{ __('Low') }} 0–{{ $lowMax }}</span>
            <span style="width:{{ $pct($mediumMax - $lowMax) }}%">{{ __('Medium') }} {{ $lowMax + 1 }}–{{ $mediumMax }}</span>
            <span style="flex:1">{{ __('High') }} {{ $mediumMax + 1 }}–{{ $total }}</span>
        </div>
    </div>
    <p class="muted small" style="margin:8px 0 14px">{{ __('The score is the number of answers that are linked to a higher chance of autism. A lower score is better.') }}</p>

    <div class="grid-2">
        <div>
            <h3>{{ __('What this means') }}</h3>
            @if ($risk === 'LOW')
                <p>{{ __(':name\'s answers show few signs linked to autism. Most children with a low score are developing as expected. A low score does not rule out autism completely, so keep watching :name\'s development.', ['name' => $name]) }}</p>
            @elseif ($risk === 'MEDIUM')
                <p>{{ __('Some of :name\'s answers are linked to a higher chance of autism or another developmental difference. A medium result does not mean :name has autism. Many children with this result do not, but a professional should take a closer look.', ['name' => $name]) }}</p>
            @else
                <p>{{ __('Many of :name\'s answers are linked to autism. This is a strong reason to have :name\'s development checked by a professional soon. It is still not a diagnosis: only a specialist assessment can tell.', ['name' => $name]) }}</p>
            @endif
        </div>
        <div>
            <h3>{{ __('What to do next') }}</h3>
            <ol class="steps">
                @if ($risk === 'LOW')
                    <li>{{ __('Keep doing everyday activities that build communication: talking, playing and reading together.') }}</li>
                    @if ($test->childAgeInMonths < 24)<li>{{ __('Screen :name again after the second birthday.', ['name' => $name]) }}</li>@endif
                    <li>{{ __('Talk to a doctor at any time if you notice new concerns, such as losing words or skills.') }}</li>
                @elseif ($risk === 'MEDIUM')
                    <li>{{ __('Book an appointment with a doctor, a child health clinic (Klinik Kesihatan) or a paediatrician.') }}</li>
                    <li>{{ __('Bring this report (download the PDF) and mention the answers listed below.') }}</li>
                    <li>{{ __('The professional may do the M-CHAT-R/F follow-up interview, which gives a clearer picture.') }}</li>
                    <li>{{ __('Do not wait: early support works best.') }}</li>
                @else
                    <li>{{ __('Contact a paediatrician or child development specialist as soon as possible.') }}</li>
                    <li>{{ __('Ask about early intervention, such as speech or occupational therapy. It can start before a diagnosis.') }}</li>
                    <li>{{ __('Bring this report (download the PDF) and mention the answers listed below.') }}</li>
                    <li>{{ __('The NGO may contact you to connect you with a therapist.') }}</li>
                @endif
            </ol>
        </div>
    </div>

    @if ($flagged->isNotEmpty())
        <h3 style="margin-top:14px">{{ __('Answers that scored a point (:count)', ['count' => $flagged->count()]) }}</h3>
        <p class="muted small" style="margin-bottom:6px">{{ __('These are the behaviours worth mentioning to a doctor. One answer alone does not mean something is wrong.') }}</p>
        <ul class="flagged">
            @foreach ($flagged as $f)
                <li><b>{{ $f['number'] }}.</b> {{ $f['question'] }} <span class="muted">({{ __('you answered') }} <b>{{ __($f['answer']) }}</b>)</span></li>
            @endforeach
        </ul>
    @endif
    <p class="disc">{{ __('Good to know: the M-CHAT-R is a screening questionnaire for children aged 16 to 30 months. It finds children who may need a closer look; it does not diagnose autism. Children develop at different speeds.') }}</p>
</div>
