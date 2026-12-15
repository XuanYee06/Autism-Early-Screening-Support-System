{{-- BPPOKU (Pindaan 2019) Bahagian A – the parts of the child form after the basic
     profile. Needs $options (config/bppoku.php), $nextOfKin and $child (null when adding). --}}
@php($o = $options)
@php($nok = $nextOfKin ?? [])
@php($editing = $child !== null)

{{-- ---- Maklumat Peribadi: items not in the basic profile (2, 4–9, 13) ---- --}}
<div class="grid2">
    @include('children.partials.input', ['name' => 'militaryIcNo', 'label' => 'Military IC number (No. KP Tentera)', 'value' => $child->militaryIcNo ?? '', 'maxlength' => 12, 'hint' => 'Only if applicable.'])
    @include('children.partials.select', ['name' => 'state', 'label' => 'State (Negeri)', 'options' => $o['states'], 'value' => $child->state ?? '', 'required' => true, 'placeholder' => 'Select…'])
</div>
<div class="grid2">
    @include('children.partials.select', ['name' => 'maritalStatus', 'label' => 'Marital status (Status Perkahwinan)', 'options' => $o['marital_status'], 'value' => $child->maritalStatus ?? 'Not married', 'required' => true])
    @include('children.partials.input', ['name' => 'numberOfChildren', 'label' => 'Number of children (Bilangan Anak)', 'type' => 'number', 'min' => 0, 'max' => 30, 'value' => $child->numberOfChildren ?? 0, 'required' => true])
</div>
<div class="grid3">
    @include('children.partials.input', ['name' => 'homePhone', 'label' => 'Home phone (Tel. Rumah)', 'value' => $child->homePhone ?? '', 'placeholder' => '07-5531234'])
    @include('children.partials.input', ['name' => 'officePhone', 'label' => 'Office phone (Tel. Pejabat)', 'value' => $child->officePhone ?? '', 'placeholder' => '03-88881234'])
    @include('children.partials.input', ['name' => 'mobilePhone', 'label' => 'Mobile phone (Tel. Bimbit)', 'value' => $child->mobilePhone ?? '', 'placeholder' => '012-3456789'])
</div>
@include('children.partials.input', ['name' => 'email', 'label' => 'Email address (Alamat E-mel)', 'type' => 'email', 'value' => $child->email ?? '', 'hint' => 'Leave the phone numbers and email empty if your child does not have them.'])
</div>{{-- closes the first card (Maklumat Peribadi) --}}

{{-- ============================================================ MAKLUMAT PENDIDIKAN --}}
<section class="card bp">
    <h2 class="bp-h">2. Education <span>(Maklumat Pendidikan)</span></h2>
    <p class="hint" style="margin-top:0">For a young child, keep “No schooling” or choose “Pre-school”.</p>
    <div class="grid2">
        @include('children.partials.select', ['name' => 'educationLevel', 'label' => 'Education level (Tahap Pendidikan)', 'options' => $o['education_level'], 'value' => $child->educationLevel ?? 'No schooling', 'required' => true])
        @include('children.partials.input', ['name' => 'educationLevelOther', 'label' => 'Other level, please state', 'value' => $child->educationLevelOther ?? '', 'class' => 'js-edu-other'])
    </div>
    <div class="grid2">
        @include('children.partials.input', ['name' => 'fieldOfStudy', 'label' => 'Field of study (Bidang Pengajian)', 'value' => $child->fieldOfStudy ?? ''])
        @include('children.partials.input', ['name' => 'institutionName', 'label' => 'School / institution (Nama Institusi)', 'value' => $child->institutionName ?? '', 'placeholder' => 'e.g. Tadika Sri Melati'])
    </div>
</section>

{{-- ============================================================ MAKLUMAT PEKERJAAN --}}
<section class="card bp">
    <h2 class="bp-h">3. Employment <span>(Maklumat Pekerjaan)</span></h2>
    <p class="hint" style="margin-top:0">For a child, keep “Not applicable” and “Not working”. The employer details then stay hidden.</p>
    <div class="grid2">
        @include('children.partials.select', ['name' => 'employmentSector', 'label' => 'Employment sector (Sektor Pekerjaan)', 'options' => $o['employment_sector'], 'value' => $child->employmentSector ?? 'Not applicable', 'required' => true])
        @include('children.partials.select', ['name' => 'employmentStatus', 'label' => 'Employment status (Status Pekerjaan)', 'options' => $o['employment_status'], 'value' => $child->employmentStatus ?? 'Not working', 'required' => true])
    </div>
    <div class="js-employer">
        <div class="grid2">
            @include('children.partials.input', ['name' => 'occupation', 'label' => 'Occupation (Pekerjaan)', 'value' => $child->occupation ?? '', 'required' => true])
            @include('children.partials.input', ['name' => 'employerName', 'label' => "Employer's name (Nama Majikan)", 'value' => $child->employerName ?? ''])
        </div>
        @include('children.partials.input', ['name' => 'employerAddress', 'label' => "Employer's address (Alamat Majikan)", 'type' => 'textarea', 'value' => $child->employerAddress ?? ''])
        <div class="grid3">
            @include('children.partials.input', ['name' => 'employerCity', 'label' => 'City (Bandar)', 'value' => $child->employerCity ?? ''])
            @include('children.partials.input', ['name' => 'employerPostcode', 'label' => 'Postcode (Poskod)', 'value' => $child->employerPostcode ?? '', 'maxlength' => 5, 'inputmode' => 'numeric'])
            @include('children.partials.select', ['name' => 'employerState', 'label' => 'State (Negeri)', 'options' => $o['states'], 'value' => $child->employerState ?? '', 'placeholder' => 'Select…'])
        </div>
        <div class="grid2">
            @include('children.partials.input', ['name' => 'employerPhone', 'label' => "Employer's phone (No. Tel. Majikan)", 'value' => $child->employerPhone ?? ''])
            @include('children.partials.select', ['name' => 'incomeRange', 'label' => 'Income (Pendapatan)', 'options' => $o['income_range'], 'value' => $child->incomeRange ?? '', 'placeholder' => 'Select…'])
        </div>
    </div>
    @include('children.partials.input', ['name' => 'otherIncomeSource', 'label' => 'Other income source (Sumber Pendapatan Lain)', 'value' => $child->otherIncomeSource ?? '', 'placeholder' => 'e.g. PERKESO, pension'])

    <label>Is the applicant looking for a job? (Adakah anda memerlukan pekerjaan?) <span class="req">*</span></label>
    @php($seek = (string) old('seekingEmployment', $editing && $child->seekingEmployment ? '1' : '0'))
    <div class="radios">
        <label><input type="radio" name="seekingEmployment" value="1" @checked($seek === '1')> Yes (Ya)</label>
        <label><input type="radio" name="seekingEmployment" value="0" @checked($seek === '0')> No (Tidak)</label>
    </div>
    @error('seekingEmployment')<div class="err">{{ $message }}</div>@enderror
</section>

{{-- ============================================================ MAKLUMAT WARIS TERDEKAT --}}
<section class="card bp">
    <h2 class="bp-h">4. Next of kin <span>(Maklumat Waris Terdekat)</span></h2>
    @unless ($editing)<p class="hint" style="margin-top:0">Filled in from your account. Check and complete the details.</p>@endunless

    <div class="grid2">
        @include('children.partials.input', ['name' => 'nextOfKin.icNo', 'label' => 'MyKad number (No. MyKad)', 'value' => $nok['icNo'] ?? '', 'placeholder' => 'YYMMDD-PB-###G', 'maxlength' => 14, 'inputmode' => 'numeric', 'hint' => 'Enter a MyKad number or a passport number.'])
        @include('children.partials.input', ['name' => 'nextOfKin.passportNo', 'label' => 'Passport number (No. Pasport)', 'value' => $nok['passportNo'] ?? '', 'maxlength' => 20])
    </div>
    @include('children.partials.input', ['name' => 'nextOfKin.fullName', 'label' => 'Full name (Nama Penuh)', 'value' => $nok['fullName'] ?? '', 'required' => true, 'maxlength' => 100])

    <div class="grid2">
        @include('children.partials.select', ['name' => 'nextOfKin.nationality', 'label' => 'Nationality (Warganegara)', 'options' => $o['nationality'], 'value' => $nok['nationality'] ?? 'Malaysia', 'required' => true])
        @include('children.partials.input', ['name' => 'nextOfKin.nationalityOther', 'label' => 'Other nationality, please state', 'value' => $nok['nationalityOther'] ?? '', 'class' => 'js-nat-other'])
    </div>
    <div class="grid2">
        @include('children.partials.select', ['name' => 'nextOfKin.relationship', 'label' => 'Relationship to the child (Hubungan)', 'options' => $o['relationship'], 'value' => $nok['relationship'] ?? ($child->relationship ?? ''), 'required' => true, 'placeholder' => 'Select…'])
        @include('children.partials.input', ['name' => 'nextOfKin.relationshipOther', 'label' => 'Other relationship, please state', 'value' => $nok['relationshipOther'] ?? '', 'class' => 'js-rel-other', 'placeholder' => 'e.g. Grandmother'])
    </div>
    <div class="grid2">
        @include('children.partials.input', ['name' => 'nextOfKin.occupation', 'label' => 'Occupation (Pekerjaan)', 'value' => $nok['occupation'] ?? ''])
        @include('children.partials.select', ['name' => 'nextOfKin.monthlyIncome', 'label' => 'Monthly income (Pendapatan Sebulan)', 'options' => $o['income_range'], 'value' => $nok['monthlyIncome'] ?? '', 'placeholder' => 'Select…'])
    </div>

    @include('children.partials.input', ['name' => 'nextOfKin.permanentAddress', 'label' => 'Permanent address (Alamat Tetap)', 'type' => 'textarea', 'value' => $nok['permanentAddress'] ?? '', 'required' => true])
    <div class="grid3">
        @include('children.partials.input', ['name' => 'nextOfKin.permanentCity', 'label' => 'City (Bandar)', 'value' => $nok['permanentCity'] ?? '', 'required' => true])
        @include('children.partials.input', ['name' => 'nextOfKin.permanentPostcode', 'label' => 'Postcode (Poskod)', 'value' => $nok['permanentPostcode'] ?? '', 'required' => true, 'maxlength' => 5, 'inputmode' => 'numeric'])
        @include('children.partials.select', ['name' => 'nextOfKin.permanentState', 'label' => 'State (Negeri)', 'options' => $o['states'], 'value' => $nok['permanentState'] ?? '', 'required' => true, 'placeholder' => 'Select…'])
    </div>

    <div class="grid3">
        @include('children.partials.input', ['name' => 'nextOfKin.homePhone', 'label' => 'Home phone (Tel. Rumah)', 'value' => $nok['homePhone'] ?? ''])
        @include('children.partials.input', ['name' => 'nextOfKin.officePhone', 'label' => 'Office phone (Tel. Pejabat)', 'value' => $nok['officePhone'] ?? ''])
        @include('children.partials.input', ['name' => 'nextOfKin.mobilePhone', 'label' => 'Mobile phone (Tel. Bimbit)', 'value' => $nok['mobilePhone'] ?? '', 'required' => true, 'placeholder' => '012-3456789'])
    </div>
    @include('children.partials.input', ['name' => 'nextOfKin.email', 'label' => 'Email address (Alamat E-mel)', 'type' => 'email', 'value' => $nok['email'] ?? ''])

    @php($same = old('nextOfKin.mailingSameAsPermanent', (! $editing || (($nok['mailingAddress'] ?? null) === ($nok['permanentAddress'] ?? null) && ($nok['mailingPostcode'] ?? null) === ($nok['permanentPostcode'] ?? null))) ? '1' : ''))
    <label class="check"><input type="checkbox" name="nextOfKin[mailingSameAsPermanent]" value="1" id="mailingSame" @checked($same === '1')> Mailing address is the same as the permanent address</label>
    <div class="js-mailing">
        @include('children.partials.input', ['name' => 'nextOfKin.mailingAddress', 'label' => 'Mailing address (Alamat Surat-Menyurat)', 'type' => 'textarea', 'value' => $nok['mailingAddress'] ?? '', 'required' => true])
        <div class="grid3">
            @include('children.partials.input', ['name' => 'nextOfKin.mailingCity', 'label' => 'City (Bandar)', 'value' => $nok['mailingCity'] ?? '', 'required' => true])
            @include('children.partials.input', ['name' => 'nextOfKin.mailingPostcode', 'label' => 'Postcode (Poskod)', 'value' => $nok['mailingPostcode'] ?? '', 'required' => true, 'maxlength' => 5, 'inputmode' => 'numeric'])
            @include('children.partials.select', ['name' => 'nextOfKin.mailingState', 'label' => 'State (Negeri)', 'options' => $o['states'], 'value' => $nok['mailingState'] ?? '', 'required' => true, 'placeholder' => 'Select…'])
        </div>
    </div>
</section>

<script>
(function () {
    const $ = (s) => document.querySelector(s);
    const toggle = (selector, show) => document.querySelectorAll(selector).forEach((el) => { el.hidden = !show; });
    function refresh() {
        toggle('.js-edu-other', $('#educationLevel').value === 'Other');
        toggle('.js-employer', $('#employmentSector').value !== 'Not applicable');
        toggle('.js-nat-other', $('#nextOfKin_nationality').value === 'Other');
        toggle('.js-rel-other', $('#nextOfKin_relationship').value === 'Other');
        toggle('.js-mailing', !$('#mailingSame').checked);
    }
    ['#educationLevel', '#employmentSector', '#nextOfKin_nationality', '#nextOfKin_relationship', '#mailingSame']
        .forEach((s) => $(s).addEventListener('change', refresh));
    refresh();

    // The parent's relationship above usually is the next of kin's relationship.
    const rel = $('#relationship'), nokRel = $('#nextOfKin_relationship');
    if (rel && nokRel) {
        rel.addEventListener('change', function () {
            if (!nokRel.value && [...nokRel.options].some((o) => o.value === rel.value)) {
                nokRel.value = rel.value;
                refresh();
            }
        });
    }
})();
</script>
