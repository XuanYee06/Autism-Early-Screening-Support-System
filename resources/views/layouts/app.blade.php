<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'AESSS') – Autism Early Screening Support System</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:Arial,Helvetica,sans-serif;color:#1f2a37;background:#F4F7FA;font-size:15px;line-height:1.45}
        a{color:#1E4E9C}
        .top{min-height:60px;background:#fff;border-bottom:1px solid #E3E8EF;display:flex;align-items:center;padding:8px 24px;gap:12px;flex-wrap:wrap}
        .logo{width:34px;height:34px;border-radius:9px;background:#1E4E9C;color:#fff;font-weight:bold;display:flex;align-items:center;justify-content:center}
        .brand{font-weight:bold}.brand small{display:block;font-weight:normal;color:#6B7785;font-size:11px}
        .spacer{flex:1}
        .nav a{margin-left:18px;color:#4A5563;text-decoration:none;font-size:14px}.nav a.on{color:#1E4E9C;font-weight:bold}
        .nav form{display:inline;margin-left:18px}
        .linkbtn{background:none;border:none;color:#4A5563;font-size:14px;cursor:pointer;text-decoration:underline}
        main{max-width:960px;margin:0 auto;padding:28px 20px}
        .narrow{max-width:460px}
        .card{background:#fff;border:1px solid #E3E8EF;border-radius:14px;padding:28px 30px;margin-top:8px}
        h1{font-size:24px;margin-bottom:6px}h2{font-size:18px;margin-bottom:8px}
        .sub{color:#6B7785;margin-bottom:18px}
        label{display:block;font-size:13px;font-weight:bold;margin:14px 0 6px}
        .req{color:#C0392B}
        input,select,textarea{width:100%;min-height:42px;border:1px solid #CBD3DD;border-radius:8px;padding:8px 12px;font-size:15px;font-family:inherit;background:#fff}
        input[readonly]{background:#F0F2F5;color:#5B6573}
        .invalid{border-color:#C0392B;background:#FFF8F7}
        .err{font-size:12.5px;color:#C0392B;margin-top:4px}
        .hint{font-size:12.5px;color:#6B7785;margin-top:4px}
        .btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:0 20px;border-radius:8px;border:none;background:#1E4E9C;color:#fff;font-weight:bold;font-size:15px;cursor:pointer;text-decoration:none}
        .btn.block{width:100%;margin-top:20px}
        .btn.sec{background:#fff;color:#1f2a37;border:1px solid #CBD3DD;font-weight:normal}
        .alert{border-radius:8px;padding:11px 14px;margin:10px 0}
        .alert.e{background:#FDECEA;color:#922B21;border:1px solid #F5C6C1}
        .alert.ok{background:#E8F6F1;color:#1D6B52;border:1px solid #BFE6D6}
        .or{display:flex;align-items:center;gap:10px;color:#9AA4AF;font-size:12px;margin:16px 0 0}.or:before,.or:after{content:'';flex:1;height:1px;background:#E3E8EF}
        .row{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
        .grid2{display:grid;grid-template-columns:1fr 1fr;gap:0 16px}
        table{width:100%;border-collapse:collapse}th{text-align:left;font-size:12.5px;color:#6B7785;padding:10px;border-bottom:1px solid #E3E8EF;background:#FAFBFC}
        td{padding:12px 10px;border-bottom:1px solid #EEF1F4}
        .seg{display:grid;grid-template-columns:1fr 1fr;gap:10px}
        .seg label{margin:0;display:flex;align-items:center;justify-content:center;min-height:42px;border:1px solid #CBD3DD;border-radius:8px;cursor:pointer;font-size:14px}
        .seg label.on{border-color:#1E4E9C;background:#EEF3FB;color:#1E4E9C}
        .seg input{position:absolute;opacity:0;width:1px;height:1px}
        .linkbtn.danger{color:#C0392B}
        :root{--brand:#1E4E9C}
        main.wide{max-width:640px}
        .btn.sm{min-height:34px;padding:0 14px;font-size:13px}
        .foot{text-align:center;font-size:12px;color:#8A94A0;margin-top:28px}
        .count{display:inline-block;min-width:18px;padding:0 5px;border-radius:9px;background:#C0392B;color:#fff;font-size:11px;text-align:center;margin-left:4px}
        .badge{display:inline-block;padding:3px 10px;border-radius:12px;font-size:12.5px;font-weight:bold}
        .badge.new{background:#1E4E9C;color:#fff}
        .risk-low{background:#E3F4EA;color:#1D6B3F}.risk-medium{background:#FFF1DB;color:#8A5300}.risk-high{background:#FDE3E1;color:#9B2117}
        .score{font-size:44px;font-weight:bold;line-height:1}
        fieldset.q{border:none;border-bottom:1px solid #EEF1F4;padding:12px 0}
        fieldset.q legend{font-weight:bold;padding:0;margin-bottom:8px;float:left;width:100%}
        fieldset.q .opt{display:inline-flex;align-items:center;gap:6px;font-weight:normal;margin:8px 28px 0 0;font-size:14.5px;clear:left}
        fieldset.q .opt input{width:auto;min-height:0}
        fieldset.q.missing{background:#FFF5F4;border-left:3px solid #C0392B;padding-left:12px}
        .qn{color:var(--brand)}
        .tabs{display:flex;flex-wrap:wrap;gap:8px;margin:18px 0 6px}
        .tabs a{padding:8px 16px;border-radius:20px;border:1px solid #DCE2EA;background:#fff;color:#1f2a37;text-decoration:none;font-weight:bold;font-size:14px}
        .tabs a.on{background:var(--brand);border-color:var(--brand);color:#fff}
        h2.cat{color:var(--brand);font-size:16px;margin:18px 0 10px}
        .aac{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:14px}
        .tile{position:relative;background:#fff;border:2px solid #E3E8EF;border-radius:14px;padding:14px 10px;cursor:pointer;display:flex;flex-direction:column;align-items:center;gap:8px;font:inherit;font-size:17px;font-weight:bold;color:#1f2a37}
        .tile img{width:84px;height:84px;object-fit:cover;border-radius:12px}
        .tile.on{border-color:var(--brand);background:#EEF3FB}
        .tile .mine{position:absolute;top:6px;right:6px;font-size:10px;background:#E4ECF8;color:var(--brand);padding:2px 6px;border-radius:8px}
        .bubble{position:fixed;left:50%;bottom:36px;transform:translateX(-50%);background:var(--brand);color:#fff;font-weight:bold;padding:12px 22px;border-radius:24px;box-shadow:0 6px 18px rgba(0,0,0,.18);font-size:16px}
        .preview{width:100px;height:100px;border:1px dashed #AFC3E3;border-radius:10px;background:#EEF3FB;display:flex;align-items:center;justify-content:center;color:#7A8796;font-size:12px;margin-top:10px;overflow:hidden}
        .preview img{width:100%;height:100%;object-fit:cover}
        .chip{display:inline-block;padding:2px 10px;border-radius:10px;background:#E8EEF8;color:var(--brand);font-size:12px;font-weight:bold}
        .note{margin-top:12px}.note.unread{border-left:4px solid var(--brand)}
        .dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--brand);margin-right:6px}
        .icon-circle{width:44px;height:44px;border-radius:50%;background:#E8EEF8;color:var(--brand);display:flex;align-items:center;justify-content:center;margin:0 auto}
        .stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:6px}
        .stat{text-align:center;padding:18px}.stat b{display:block;font-size:30px;color:var(--brand)}.stat span{font-size:13px;color:#6B7785}
        .bar-row{display:grid;grid-template-columns:110px 1fr 90px;align-items:center;gap:12px;margin:12px 0}
        .bar-label{font-weight:bold;font-size:14px}.bar-val{text-align:right;font-size:14px;color:#6B7785}.bar-val b{color:#1f2a37}
        .bar{height:12px;border-radius:6px;background:#E3E8EF;overflow:hidden}.fill{display:block;height:100%;border-radius:6px}
        .fill.low{background:#1F7A4A}.fill.medium{background:#A86200}.fill.high{background:#B8322A}
        .banner{display:flex;justify-content:space-between;align-items:center;gap:12px;background:#EEF3FB;border:1px solid #C9D8F0;border-radius:10px;padding:12px 16px;margin-bottom:12px}
        .disc{font-size:12.5px;color:#6B7785;margin-top:12px}
        .alert.w{background:#FFF6E5;color:#7A4B00;border:1px solid #F3D9A4}
        .qtable td{vertical-align:top}.qtable tr.off td{color:#9AA4AF}.qtable .acts{white-space:nowrap;text-align:right}
        .qtable .acts form{display:inline}.iconbtn{background:#fff;border:1px solid #CBD3DD;border-radius:6px;min-width:30px;height:30px;cursor:pointer;font-size:13px;margin-left:4px}
        .iconbtn:disabled{opacity:.35;cursor:default}.tag{display:inline-block;padding:1px 7px;border-radius:8px;font-size:11px;font-weight:bold;margin:4px 4px 0 0;background:#EEF1F4;color:#4A5563}
        .tag.edit{background:#FFF1DB;color:#8A5300}.tag.new{background:#E8EEF8;color:var(--brand)}.tag.off{background:#F0F2F5;color:#8A94A0}
        @media (max-width:640px){.grid2{grid-template-columns:1fr}.nav a{margin-left:10px}.card{padding:22px 18px}table,thead,tbody,tr,td{display:block}th{display:none}td{border:none;padding:4px 0}tr{border-bottom:1px solid #EEF1F4;padding:10px 0}}
    </style>
</head>
<body>
<header class="top">
    <div class="logo">A</div>
        <div class="brand">AESSS<small>@if (isset($authUser)){{ $authUser->hasRole('NGO_STAFF') ? __('NGO Admin Portal') : __('Parent Portal') }}@else {{ __('Autism Early Screening Support System') }} @endif</small></div>
    <div class="spacer"></div>
    <select aria-label="Language" onchange="location.href=this.value" style="width:auto;min-height:34px;padding:4px 10px;font-size:13px">
        <option value="{{ route('language.switch', 'en') }}" @selected(app()->getLocale() === 'en')>English</option>
        <option value="{{ route('language.switch', 'ms') }}" @selected(app()->getLocale() === 'ms')>Bahasa Melayu</option>
        <option value="{{ route('language.switch', 'zh') }}" @selected(app()->getLocale() === 'zh')>中文</option>
    </select>
    @isset($authUser)
        <nav class="nav">
            @if ($authUser->hasRole('PARENT'))
                <a href="{{ route('parent.dashboard') }}" class="{{ request()->routeIs('parent.dashboard') ? 'on' : '' }}">{{ __('Dashboard') }}</a>
                <a href="{{ route('children.index') }}" class="{{ request()->routeIs('children.*') ? 'on' : '' }}">{{ __('My Children') }}</a>
                <a href="{{ route('screening.index') }}" class="{{ request()->routeIs('screening.*') ? 'on' : '' }}">{{ __('Screening') }}</a>
                <a href="{{ route('communication.index') }}" class="{{ request()->routeIs('communication.*') ? 'on' : '' }}">{{ __('Communication') }}</a>
                <a href="{{ route('notifications.index') }}" class="{{ request()->routeIs('notifications.*') ? 'on' : '' }}">{{ __('Notifications') }} @if (($unreadCount ?? 0) > 0) <span class="count">{{ $unreadCount }}</span>@endif</a>
                <a href="{{ route('profile.show') }}" class="{{ request()->routeIs('profile.*') ? 'on' : '' }}">{{ __('View Profile') }}</a>
            @else
                <a href="{{ route('ngo.dashboard') }}" class="{{ request()->routeIs('ngo.dashboard') ? 'on' : '' }}">{{ __('Dashboard') }}</a>
                <a href="{{ route('ngo.statistics') }}" class="{{ request()->routeIs('ngo.statistics') ? 'on' : '' }}">{{ __('Analytics') }}</a>
                <a href="{{ route('ngo.questions.index') }}" class="{{ request()->routeIs('ngo.questions.*') ? 'on' : '' }}">{{ __('M-CHAT-R Questions') }}</a>
                <a href="{{ route('ngo.notifications.create') }}" class="{{ request()->routeIs('ngo.notifications.*') ? 'on' : '' }}">{{ __('Create Notification') }}</a>
                <a href="{{ route('staff.profile') }}" class="{{ request()->routeIs('staff.profile') ? 'on' : '' }}">{{ __('View Profile') }}</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="linkbtn" type="submit">{{ __('Log out') }}</button></form>
        </nav>
    @endisset
</header>
<main class="@yield('main_class')">
    @if (session('success'))
        <div class="alert ok" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->has('child'))
        <div class="alert e" role="alert">{{ $errors->first('child') }}</div>
    @endif
    @yield('content')
    @isset($authUser)
        <p class="foot">{{ __('This is a screening tool and not a medical diagnosis.') }}</p>
    @endisset
</main>
</body>
</html>
