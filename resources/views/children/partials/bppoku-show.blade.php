{{-- BPPOKU (Pindaan 2019) Bahagian A on the profile page, after the basic profile.
     Needs $child and $options (config/bppoku.php). --}}
@php
    $o = $options;
    $label = fn ($list, $value) => $value === null || $value === '' ? '–' : ($o[$list][$value] ?? $value);
    $v = fn ($value) => ($value === null || $value === '') ? '–' : $value;
    $n = $child->nextOfKin;
@endphp
@include('children.partials.bppoku-styles')

<section class="card bp">
    <h2 class="bp-h">1. Personal details <span>(Maklumat Peribadi – BPPOKU Bahagian A)</span></h2>
    <table class="kv">
        <tr><th>Military IC number</th><td>{{ $v($child->militaryIcNo) }}</td></tr>
        <tr><th>Marital status</th><td>{{ $label('marital_status', $child->maritalStatus) }}</td></tr>
        <tr><th>Number of children</th><td>{{ $child->numberOfChildren ?? 0 }}</td></tr>
        <tr><th>Home / office / mobile phone</th><td>{{ $v($child->homePhone) }} &nbsp;/&nbsp; {{ $v($child->officePhone) }} &nbsp;/&nbsp; {{ $v($child->mobilePhone) }}</td></tr>
        <tr><th>Email address</th><td>{{ $v($child->email) }}</td></tr>
        <tr><th>State</th><td>{{ $v($child->state) }}</td></tr>
    </table>
</section>

<section class="card bp">
    <h2 class="bp-h">2. Education <span>(Maklumat Pendidikan)</span></h2>
    <table class="kv">
        <tr><th>Education level</th><td>{{ $child->educationLevel === 'Other' ? $child->educationLevelOther : $label('education_level', $child->educationLevel) }}</td></tr>
        <tr><th>Field of study</th><td>{{ $v($child->fieldOfStudy) }}</td></tr>
        <tr><th>School / institution</th><td>{{ $v($child->institutionName) }}</td></tr>
    </table>
</section>

<section class="card bp">
    <h2 class="bp-h">3. Employment <span>(Maklumat Pekerjaan)</span></h2>
    <table class="kv">
        <tr><th>Employment sector</th><td>{{ $label('employment_sector', $child->employmentSector) }}</td></tr>
        <tr><th>Employment status</th><td>{{ $label('employment_status', $child->employmentStatus) }}</td></tr>
        @if ($child->employmentSector && $child->employmentSector !== 'Not applicable')
            <tr><th>Occupation</th><td>{{ $v($child->occupation) }}</td></tr>
            <tr><th>Employer</th><td>{{ $v($child->employerName) }}</td></tr>
            <tr><th>Employer's address</th><td>{{ $child->employerAddress ? trim("{$child->employerAddress}, {$child->employerPostcode} {$child->employerCity}, {$child->employerState}", ', ') : '–' }}</td></tr>
            <tr><th>Employer's phone</th><td>{{ $v($child->employerPhone) }}</td></tr>
            <tr><th>Income</th><td>{{ $label('income_range', $child->incomeRange) }}</td></tr>
        @endif
        <tr><th>Other income source</th><td>{{ $v($child->otherIncomeSource) }}</td></tr>
        <tr><th>Looking for a job</th><td>{{ $child->seekingEmployment ? 'Yes (Ya)' : 'No (Tidak)' }}</td></tr>
    </table>
</section>

<section class="card bp">
    <h2 class="bp-h">4. Next of kin <span>(Maklumat Waris Terdekat)</span></h2>
    @if ($n)
        <table class="kv">
            <tr><th>MyKad / passport number</th><td>{{ $v($n->icNo) }} @if ($n->passportNo) &nbsp;/&nbsp; {{ $n->passportNo }} @endif</td></tr>
            <tr><th>Full name</th><td>{{ $n->fullName }}</td></tr>
            <tr><th>Nationality</th><td>{{ $n->nationalityText() }}</td></tr>
            <tr><th>Relationship</th><td>{{ $n->relationshipText() }}</td></tr>
            <tr><th>Occupation</th><td>{{ $v($n->occupation) }}</td></tr>
            <tr><th>Monthly income</th><td>{{ $label('income_range', $n->monthlyIncome) }}</td></tr>
            <tr><th>Permanent address</th><td>{{ "{$n->permanentAddress}, {$n->permanentPostcode} {$n->permanentCity}, {$n->permanentState}" }}</td></tr>
            <tr><th>Home / office / mobile phone</th><td>{{ $v($n->homePhone) }} &nbsp;/&nbsp; {{ $v($n->officePhone) }} &nbsp;/&nbsp; {{ $n->mobilePhone }}</td></tr>
            <tr><th>Email address</th><td>{{ $v($n->email) }}</td></tr>
            <tr><th>Mailing address</th><td>{{ "{$n->mailingAddress}, {$n->mailingPostcode} {$n->mailingCity}, {$n->mailingState}" }}</td></tr>
        </table>
    @else
        <p class="sub" style="margin:0">No next of kin recorded. <a href="{{ route('children.edit', $child->childID) }}">Add the details</a>.</p>
    @endif
</section>

<p class="no-print" style="margin-top:14px"><button class="btn sec" type="button" onclick="window.print()">Print BPPOKU Bahagian A</button></p>
