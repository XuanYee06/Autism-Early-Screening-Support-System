{{-- Rows of total + low/medium/high bars. $data from ReportDA::detailed(). --}}
@if (empty($data))
    <p class="muted small">{{ __('No data yet.') }}</p>
@else
    @php($top = max(1, max(array_column($data, 'total'))))
    @foreach ($data as $name => $d)
        <div style="margin:10px 0">
            <div class="row small"><b>{{ __($name) }}</b><span class="muted">{{ $d['total'] }} &middot; <span style="color:#1F7A4A">{{ $d['LOW'] }}</span> / <span style="color:#A86200">{{ $d['MEDIUM'] }}</span> / <span style="color:#B8322A">{{ $d['HIGH'] }}</span></span></div>
            <div style="display:flex;height:10px;border-radius:5px;overflow:hidden;background:#EEF1F4;margin-top:4px;width:{{ max(8, round($d['total'] * 100 / $top)) }}%">
                <span style="flex:{{ $d['LOW'] }};background:#1F7A4A"></span><span style="flex:{{ $d['MEDIUM'] }};background:#C27C0E"></span><span style="flex:{{ $d['HIGH'] }};background:#B8322A"></span>
            </div>
        </div>
    @endforeach
@endif
