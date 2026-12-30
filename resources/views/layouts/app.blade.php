<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'AESSS') – {{ __('Autism Early Screening Support System') }}</title>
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
    
        /* ---------- app shell: left sidebar + top bar (signed-in pages) ---------- */
        body.shell{display:flex;min-height:100vh}
        .sidebar{width:252px;flex:0 0 252px;background:#0F2D5C;color:#C9D6EC;display:flex;flex-direction:column;position:sticky;top:0;height:100vh;overflow-y:auto;transition:transform .25s ease;z-index:40}
        .side-brand{display:flex;align-items:center;gap:10px;padding:20px 20px 14px;color:#fff;text-decoration:none}
        .side-brand .logo{background:#fff;color:#0F2D5C;width:36px;height:36px}
        .side-brand b{display:block;font-size:16px;letter-spacing:.5px}.side-brand small{display:block;font-size:11px;color:#9FB4D6}
        .side-nav{padding:6px 12px;flex:1}
        .side-group{font-size:10.5px;text-transform:uppercase;letter-spacing:1px;color:#7F96BD;margin:16px 10px 6px}
        .side-link{display:flex;align-items:center;gap:11px;padding:9px 12px;border-radius:9px;color:#D6E0F0;text-decoration:none;font-size:14px;margin:2px 0;transition:background .15s,color .15s}
        .side-link svg{width:18px;height:18px;flex:0 0 18px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;opacity:.85}
        .side-link:hover{background:rgba(255,255,255,.08);color:#fff}
        .side-link.on{background:#fff;color:#0F2D5C;font-weight:bold;box-shadow:0 2px 8px rgba(0,0,0,.18)}
        .side-link.on svg{opacity:1}
        .side-badge{margin-left:auto;background:#E5484D;color:#fff;border-radius:10px;font-size:11px;padding:1px 7px;font-weight:bold}
        .side-user{display:flex;align-items:center;gap:10px;padding:14px 16px;border-top:1px solid rgba(255,255,255,.1)}
        .avatar{width:36px;height:36px;border-radius:50%;background:#3B6FC4;color:#fff;font-weight:bold;display:flex;align-items:center;justify-content:center;font-size:14px;flex:0 0 36px}
        .side-user .who{flex:1;min-width:0}.side-user .who b{display:block;color:#fff;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .side-user .who small{color:#9FB4D6;font-size:11px}
        .side-user form button{background:none;border:none;color:#C9D6EC;cursor:pointer;padding:6px;border-radius:8px;display:flex}
        .side-user form button:hover{background:rgba(255,255,255,.1);color:#fff}
        .side-user svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        .app{flex:1;min-width:0;display:flex;flex-direction:column}
        .topbar{height:62px;background:#fff;border-bottom:1px solid #E3E8EF;display:flex;align-items:center;gap:14px;padding:0 26px;position:sticky;top:0;z-index:30}
        .topbar .crumb{font-size:13px;color:#6B7785}.topbar .crumb b{color:#1f2a37;font-size:15px;display:block}
        .menu-btn{display:none;background:none;border:1px solid #DCE2EA;border-radius:8px;width:38px;height:38px;cursor:pointer;align-items:center;justify-content:center}
        .menu-btn svg{width:20px;height:20px;fill:none;stroke:#1f2a37;stroke-width:2;stroke-linecap:round}
        .bell{position:relative;display:flex;width:38px;height:38px;border-radius:50%;align-items:center;justify-content:center;color:#4A5563;transition:background .15s}
        .bell:hover{background:#F0F3F8}.bell svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        .bell b{position:absolute;top:3px;right:2px;background:#E5484D;color:#fff;font-size:10px;border-radius:9px;padding:0 5px;line-height:16px}
        .chip-user{display:flex;align-items:center;gap:8px;font-size:13px;color:#4A5563}.chip-user .avatar{width:32px;height:32px;flex-basis:32px;font-size:12px}
        body.shell main{max-width:1120px;width:100%;margin:0 auto;padding:26px 28px 40px}
        body.shell main.narrow{max-width:520px}body.shell main.wide{max-width:760px}
        .scrim{display:none}
        @media (max-width:900px){
            .sidebar{position:fixed;left:0;top:0;transform:translateX(-100%)}
            body.nav-open .sidebar{transform:none}
            body.nav-open .scrim{display:block;position:fixed;inset:0;background:rgba(15,25,45,.45);z-index:35}
            .menu-btn{display:flex}.chip-user span{display:none}
            body.shell main{padding:20px 16px 32px}
        }
        /* ---------- shared interactive bits ---------- */
        .alert{animation:slideIn .25s ease;position:relative}
        .alert .x{position:absolute;right:10px;top:8px;background:none;border:none;font-size:18px;line-height:1;cursor:pointer;color:inherit;opacity:.6}
        @keyframes slideIn{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:none}}
        .btn{transition:filter .15s,transform .05s}.btn:hover{filter:brightness(1.08)}.btn:active{transform:translateY(1px)}
        .btn.loading{pointer-events:none;opacity:.7}
        .btn.ghost{background:#EEF3FB;color:#1E4E9C}
        .btn.danger{background:#C0392B}
        .card{box-shadow:0 1px 2px rgba(16,24,40,.04)}
        tr[data-href]{cursor:pointer;transition:background .12s}tr[data-href]:hover td{background:#F5F8FD}
        a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible{outline:3px solid #9DB8E6;outline-offset:1px}
        .page-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:14px}
        .page-head h1{margin-bottom:2px}.page-head .sub{margin-bottom:0}
        .actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
        .kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin:6px 0 14px}
        .kpi{background:#fff;border:1px solid #E3E8EF;border-radius:14px;padding:16px 18px;position:relative;overflow:hidden}
        .kpi b{display:block;font-size:28px;color:#1f2a37;line-height:1.1}.kpi span{font-size:12.5px;color:#6B7785}
        .kpi i{position:absolute;right:14px;top:14px;width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-style:normal;background:#EEF3FB;color:#1E4E9C}
        .kpi i svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        .kpi.red i{background:#FDE3E1;color:#B8322A}.kpi.amber i{background:#FFF1DB;color:#A86200}.kpi.green i{background:#E3F4EA;color:#1F7A4A}
        .grid-2{display:grid;grid-template-columns:1fr 1fr;gap:16px}.grid-3{display:grid;grid-template-columns:2fr 1fr;gap:16px}
        @media (max-width:900px){.grid-2,.grid-3{grid-template-columns:1fr}}
        .filters{display:grid;grid-template-columns:2fr repeat(5,1fr);gap:10px;align-items:end}
        .filters label{margin:0 0 4px;font-size:12px;color:#6B7785}
        @media (max-width:1000px){.filters{grid-template-columns:1fr 1fr}}
        .pill{display:inline-block;padding:2px 9px;border-radius:10px;font-size:12px;font-weight:bold;background:#EEF1F4;color:#4A5563}
        .pill.ok{background:#E3F4EA;color:#1D6B3F}.pill.no{background:#F0F2F5;color:#8A94A0}
        .muted{color:#6B7785}.small{font-size:12.5px}
        .pager{display:flex;gap:6px;justify-content:flex-end;align-items:center;margin-top:14px;flex-wrap:wrap}
        .pager a,.pager span{min-width:34px;height:34px;display:inline-flex;align-items:center;justify-content:center;border:1px solid #DCE2EA;border-radius:8px;text-decoration:none;font-size:13px;padding:0 8px;background:#fff}
        .pager .cur{background:#1E4E9C;color:#fff;border-color:#1E4E9C}.pager .dis{opacity:.4}
        .seg-tabs{display:inline-flex;background:#EEF1F4;border-radius:10px;padding:4px;gap:4px;flex-wrap:wrap}
        .seg-tabs a{padding:7px 16px;border-radius:8px;text-decoration:none;color:#4A5563;font-size:14px;font-weight:bold}
        .seg-tabs a.on{background:#fff;color:#1E4E9C;box-shadow:0 1px 3px rgba(0,0,0,.1)}
        .empty{text-align:center;padding:30px 10px;color:#6B7785}
        .timeline{list-style:none}.timeline li{position:relative;padding:0 0 14px 22px;border-left:2px solid #E3E8EF;margin-left:6px}
        .timeline li:before{content:'';position:absolute;left:-7px;top:3px;width:12px;height:12px;border-radius:50%;background:#1E4E9C;border:2px solid #fff;box-shadow:0 0 0 1px #C9D8F0}
        details.box{border:1px solid #E3E8EF;border-radius:10px;padding:10px 14px;margin-top:10px;background:#fff}
        details.box summary{cursor:pointer;font-weight:bold}
        .dropdown{position:relative;display:inline-block}
        .dropdown-menu{display:none;position:absolute;right:0;top:calc(100% + 6px);background:#fff;border:1px solid #E3E8EF;border-radius:10px;box-shadow:0 10px 30px rgba(16,24,40,.12);min-width:220px;padding:6px;z-index:20}
        .dropdown.open .dropdown-menu{display:block}
        .dropdown-menu a{display:block;padding:9px 12px;border-radius:8px;color:#1f2a37;text-decoration:none;font-size:14px}.dropdown-menu a:hover{background:#F0F3F8}
        .dropdown-menu small{display:block;color:#6B7785;font-size:12px}
        .meter{height:8px;border-radius:5px;background:#E3E8EF;overflow:hidden}.meter span{display:block;height:100%;background:#1E4E9C;border-radius:5px}
        .meter span.full{background:#B8322A}
        @media print{.sidebar,.topbar,.no-print{display:none !important}body.shell{display:block}}
        .profile-hero{display:flex;align-items:center;gap:20px;background:linear-gradient(135deg,#0F2D5C,#1E4E9C);color:#fff;border-radius:16px;padding:26px 28px;margin-bottom:14px;flex-wrap:wrap}
        .profile-hero .who{flex:1;min-width:220px}.profile-hero h1{font-size:32px;margin:0 0 8px;line-height:1.15}
        .profile-hero .chip{background:rgba(255,255,255,.18);color:#fff;font-size:13px;padding:3px 12px}
        .profile-hero .muted{color:#C9D6EC}.profile-hero p{margin:4px 0}
        .profile-hero .btn{background:#fff;color:#0F2D5C}
        .avatar.big{width:76px;height:76px;flex:0 0 76px;font-size:28px;background:#fff;color:#1E4E9C;box-shadow:0 4px 14px rgba(0,0,0,.2)}
        /* ---------- statistics & reports (output design: summary / exception / detailed) ---------- */
        .report-tabs{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:0 0 16px}
        .report-tabs a{display:block;background:#fff;border:1px solid #DCE2EA;border-radius:12px;padding:12px 16px;text-decoration:none;color:inherit;transition:border-color .15s,box-shadow .15s}
        .report-tabs a b{display:flex;align-items:center;gap:8px;font-size:15.5px}.report-tabs a small{display:block;color:#6B7785;font-size:12.5px;margin-top:3px}
        .report-tabs a.on{border-color:#1E4E9C;box-shadow:0 0 0 2px rgba(30,78,156,.18);background:#F5F8FD}.report-tabs a:hover{border-color:#9DB4DA}
        .count.red{background:#B8322A;color:#fff}
        .hero-alert{display:flex;align-items:center;gap:24px;flex-wrap:wrap;background:linear-gradient(135deg,#8E1F18,#C0392B);color:#fff;border-radius:16px;padding:22px 28px;margin-bottom:14px;box-shadow:0 6px 18px rgba(184,50,42,.25)}
        .hero-alert.ok{background:linear-gradient(135deg,#155E37,#1F7A4A);box-shadow:none}
        .hero-num{font-size:72px;font-weight:800;line-height:1;min-width:90px;text-align:center}
        .hero-text{flex:1;min-width:260px}.hero-text h2{font-size:24px;margin:0 0 10px;color:#fff}
        .hero-chips{display:flex;flex-wrap:wrap;gap:6px}.hero-chips span{background:rgba(255,255,255,.12);border-radius:20px;padding:4px 12px;font-size:13px;opacity:.7}
        .hero-chips span.on{background:rgba(255,255,255,.24);opacity:1}.hero-chips b{font-size:14px}
        .hero-btn{background:#fff !important;color:#8E1F18 !important}
        .risk-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:12px}
        .risk-card{display:block;border-radius:14px;padding:18px 20px;text-decoration:none;color:#1f2a37;background:#fff;border:1px solid #E3E8EF;border-top:6px solid}
        .risk-card b{display:block;font-size:44px;line-height:1.05}.risk-card span{display:block;font-size:15px;font-weight:bold;margin-top:4px}.risk-card small{color:#6B7785}
        .risk-card.red{border-top-color:#C9483F}.risk-card.red b{color:#B8322A}.risk-card.amber{border-top-color:#D99A1E}.risk-card.amber b{color:#A86A00}.risk-card.green{border-top-color:#3E9B66}.risk-card.green b{color:#1F7A4A}
        .risk-card:hover{box-shadow:0 4px 14px rgba(0,0,0,.08)}
        .stat-strip{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:0;background:#fff;border:1px solid #E3E8EF;border-radius:12px;margin-bottom:14px;overflow:hidden}
        .stat-strip div{padding:10px 14px;border-right:1px solid #EEF1F4}.stat-strip div:last-child{border-right:0}
        .stat-strip b{display:block;font-size:18px}.stat-strip span{font-size:11.5px;color:#6B7785}
        .stat-strip .red b{color:#B8322A}.stat-strip .amber b{color:#A86A00}.stat-strip .green b{color:#1F7A4A}
        .rtable tr.muted td{color:#9AA4AF}
        .ex-group{border-left:5px solid #CBD3DD}.ex-high_no_therapist{border-left-color:#B8322A}.ex-medium_no_therapist{border-left-color:#D99A1E}.ex-reminders_done{border-left-color:#7B5EA7}.ex-not_screened{border-left-color:#1E4E9C}
        .report-footer{text-align:center;font-weight:bold;padding:12px;border-top:2px solid #E3E8EF;margin-top:6px}
        .detail-table tr.group-head td{background:#EEF3FB;font-weight:bold;color:#1E4E9C;padding-top:10px}
        .detail-table tr.group-foot td{font-weight:bold;background:#FAFBFC;border-bottom:2px solid #E3E8EF;font-size:13px}
        .rtable.detail-table tfoot td{background:#1E4E9C;color:#fff;border-bottom:0}
        @media (max-width:800px){.report-tabs,.risk-cards{grid-template-columns:1fr}.hero-num{font-size:54px}}
        /* ---------- detailed report ---------- */
        .report-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:4px 0 12px;flex-wrap:wrap}
        .secno{display:inline-flex;width:24px;height:24px;border-radius:50%;background:#1E4E9C;color:#fff;font-size:12px;align-items:center;justify-content:center;margin-right:8px;vertical-align:2px}
        .rtable{margin-top:12px}.rtable .num{text-align:right;font-variant-numeric:tabular-nums}.rtable th.num{text-align:right}
        .rtable tfoot td{font-weight:bold;border-top:2px solid #E3E8EF;border-bottom:none;background:#FAFBFC}
        .stack{display:flex;height:12px;border-radius:6px;overflow:hidden;background:#EEF1F4}.stack span{height:100%}
        .stack .low,.legend i.low,.band.low{background:#3E9B66}.stack .medium,.legend i.medium,.band.medium{background:#D99A1E}.stack .high,.legend i.high,.band.high{background:#C9483F}
        .legend{display:flex;gap:16px;flex-wrap:wrap;font-size:12px;color:#6B7785;margin-top:12px}.legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:5px;vertical-align:-1px}
        .bandrow{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:6px 0 10px}
        .band{border-radius:10px;padding:8px 12px;color:#fff}.band b{display:block;font-size:22px}.band span{font-size:12px;opacity:.95}
        .cover-bar{height:16px;border-radius:8px;background:#FDE3E1;overflow:hidden}.cover-bar span{display:block;height:100%;background:#3E9B66;border-radius:8px}
        table.mini{margin-top:14px}table.mini td{padding:8px 4px;font-size:14px}table.mini .num{text-align:right}
        .bulkbar{display:flex;align-items:center;gap:12px;flex-wrap:wrap;background:#fff;border:1px solid #E3E8EF;border-radius:12px;padding:10px 14px;margin-bottom:10px;position:sticky;top:70px;z-index:5}
        .bulkbar .spacer{flex:1}.bulkbar button:disabled{opacity:.45;cursor:not-allowed}
        input.sel{width:18px;height:18px;min-height:0;flex:0 0 18px;accent-color:#1E4E9C;cursor:pointer;margin-top:2px}
        .selectable.selected{box-shadow:0 0 0 2px #1E4E9C inset;background:#F5F8FD}
        @media (max-width:520px){.profile-hero h1{font-size:24px}}
        @media (max-width:520px){.topbar .crumb span{display:none}.topbar{gap:8px;padding:0 12px}}
        /* ---------- notifications: urgency ---------- */
        .badge.urg{font-size:11.5px}.badge.urg.urgent{background:#B8322A;color:#fff}.badge.urg.important{background:#FFF1DB;color:#8A5300}.badge.urg.info{background:#E8EEF8;color:#1E4E9C}
        .note.urg-urgent{border-left:4px solid #B8322A}.note.urg-important{border-left:4px solid #D69200}.note.urg-info.unread{border-left:4px solid var(--brand)}
        .inbox-row{display:flex;gap:14px;justify-content:space-between;align-items:flex-start;padding:14px 18px;border-bottom:1px solid #EEF1F4;border-left:4px solid transparent;flex-wrap:wrap}
        .inbox-row.unread{background:#F8FAFF}.inbox-row.urg-urgent{border-left-color:#B8322A}.inbox-row.urg-important{border-left-color:#D69200}
        .ib-main{flex:1;min-width:240px}.ib-acts{display:flex;gap:6px;align-items:center}
        label.switch,label.check,label.radio{display:flex;gap:10px;align-items:flex-start;font-weight:normal;font-size:14.5px;margin:10px 0;cursor:pointer}
        label.switch input,label.check input,label.radio input{width:auto;min-height:0;margin-top:3px;accent-color:#1E4E9C}
        label.check small{display:block;color:#6B7785;font-size:12.5px}
        /* ---------- eligibility indicator ---------- */
        .elig{display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:12px;font-size:12.5px;font-weight:bold;white-space:nowrap}
        .elig i{width:8px;height:8px;border-radius:50%;display:inline-block}
        .elig.ok{background:#E3F4EA;color:#1D6B3F}.elig.ok i{background:#1F7A4A;box-shadow:0 0 0 3px rgba(31,122,74,.2)}
        .elig.wait{background:#FFF1DB;color:#8A5300}.elig.wait i{background:#D69200}
        .elig.no{background:#F0F2F5;color:#6B7785}.elig.no i{background:#9AA4AF}
        /* ---------- parent dashboard: child tabs and latest result ---------- */
        .child-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:4px 0 12px}
        .child-tabs button{display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #DCE2EA;border-radius:12px;padding:8px 14px;cursor:pointer;font:inherit;text-align:left;position:relative;transition:border-color .15s,box-shadow .15s}
        .child-tabs button small{display:block;font-size:11.5px;color:#6B7785}
        .child-tabs button.on{border-color:#1E4E9C;box-shadow:0 0 0 2px rgba(30,78,156,.15);background:#F5F8FD}
        .rdot{width:9px;height:9px;border-radius:50%;display:inline-block;margin-left:4px}.rdot.low{background:#1F7A4A}.rdot.medium{background:#D69200}.rdot.high{background:#B8322A}
        .child-panel{margin-bottom:16px}
        .latest-result{display:flex;gap:18px;align-items:center;flex-wrap:wrap;margin-top:12px;padding:14px 16px;border-radius:12px;background:#F8FAFC;border-left:5px solid #CBD3DD}
        .risk-border-low{border-left-color:#1F7A4A !important}.risk-border-medium{border-left-color:#D69200 !important}.risk-border-high{border-left-color:#B8322A !important}
        .card.cmp{border-left:5px solid #CBD3DD}
        .lr-score{display:flex;align-items:baseline;gap:4px}
        h3{font-size:15px;margin-bottom:6px}
        /* ---------- result explanation ---------- */
        .scale{margin:6px 0 4px}.scale-bar{position:relative;display:flex;height:14px;border-radius:7px;overflow:visible;margin-top:26px}
        .scale-bar .z{height:100%}.scale-bar .z.low{background:#7BC79B;border-radius:7px 0 0 7px}.scale-bar .z.medium{background:#F2C46B}.scale-bar .z.high{background:#E58C84;border-radius:0 7px 7px 0}
        .scale-bar .marker{position:absolute;top:-24px;transform:translateX(-50%);display:flex;flex-direction:column;align-items:center}
        .scale-bar .marker b{background:#1f2a37;color:#fff;border-radius:6px;padding:1px 7px;font-size:12px}
        .scale-bar .marker:after{content:'';width:3px;height:22px;background:#1f2a37;border-radius:2px}
        .scale-legend{display:flex;font-size:11.5px;color:#6B7785;margin-top:4px}.scale-legend span{padding-right:4px}
        ol.steps{padding-left:20px}ol.steps li{margin:4px 0}
        ul.flagged{list-style:none}ul.flagged li{padding:6px 10px;border-radius:8px;background:#FFF6F5;margin:4px 0;font-size:14px}
        /* ---------- compare ---------- */
        .compare-head{display:grid;grid-template-columns:1fr auto 1fr;gap:12px;align-items:stretch;margin:12px 0}
        .cmp-arrow{display:flex;flex-direction:column;align-items:center;justify-content:center;min-width:120px;text-align:center;color:#6B7785}
        .cmp-arrow b{font-size:28px;color:#1f2a37}.cmp-arrow.down b{color:#1F7A4A}.cmp-arrow.up b{color:#B8322A}.cmp-arrow span{font-size:12px}
        @media (max-width:700px){.compare-head{grid-template-columns:1fr}}
        .ans-risk{color:#B8322A;font-weight:bold}
        /* ---------- AAC personalisation ---------- */
        .tile-wrap{position:relative;display:flex}.tile-wrap .tile{flex:1}
        .tile-wrap.is-hidden{display:none}
        .tile .taps{font-size:11px;font-weight:normal;color:#6B7785}
        .tile-ctl{display:none;position:absolute;width:32px;height:32px;border-radius:50%;border:1px solid #DCE2EA;background:#fff;cursor:pointer;align-items:center;justify-content:center;font-size:18px;line-height:1;color:#8A94A0;box-shadow:0 1px 4px rgba(0,0,0,.12)}
        .tile-ctl.fav{top:-8px;left:-8px}.tile-ctl.fav.on{color:#E0A100;border-color:#F3D9A4;background:#FFF9E8}
        .tile-ctl.eye{top:-8px;right:-8px}.tile-ctl.eye svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2}
        body.aac-editing .tile-ctl{display:flex}
        body.aac-editing .tile-wrap.is-hidden{display:flex;opacity:.4}
        body.aac-editing .tile-wrap.is-hidden .tile-ctl.eye{color:#B8322A;opacity:1}
        body.aac-editing .tile{border-style:dashed}
    </style>
    <meta name="theme-color" content="#0E2C6E">
    <link rel="stylesheet" href="{{ asset('css/aesss-theme.css') }}?v=12">
    <script src="{{ asset('js/aesss-ui.js') }}?v=3" defer></script>
</head>
@isset($authUser)
@php($portal = $authUser->hasRole('PARENT') ? 'parent' : 'ngo')
@php($portalName = ['parent' => __('Parent Portal'), 'ngo' => __('NGO Admin Portal')][$portal])
@php($homeRoute = ['parent' => 'parent.dashboard', 'ngo' => 'ngo.dashboard'][$portal])
<body class="shell">
<aside class="sidebar" id="sidebar" aria-label="{{ __('Main menu') }}">
    <a class="side-brand" href="{{ route($homeRoute) }}">
        <div class="logo">A</div>
        <div><b>{{ __('AESSS') }}</b><small>{{ $portalName }}</small></div>
    </a>
    <nav class="side-nav">
        @if ($portal === 'parent')
                <div class="side-group">{{ __('Overview') }}</div>
                <a href="{{ route('parent.dashboard') }}" class="side-link {{ request()->routeIs('parent.dashboard') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg><span>{{ __('Dashboard') }}</span></a>
                <div class="side-group">{{ __('My Family') }}</div>
                <a href="{{ route('children.index') }}" class="side-link {{ request()->routeIs('children.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></svg><span>{{ __('My Children') }}</span></a>
                <div class="side-group">{{ __('Screening') }}</div>
                <a href="{{ route('screening.index') }}" class="side-link {{ request()->routeIs('screening.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/></svg><span>{{ __('M-CHAT-R Screening') }}</span></a>
                <a href="{{ route('reports.index') }}" class="side-link {{ request()->routeIs('reports.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg><span>{{ __('My Reports') }}</span></a>
                <div class="side-group">{{ __('Support') }}</div>
                <a href="{{ route('communication.index') }}" class="side-link {{ request()->routeIs('communication.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg><span>{{ __('Communication Board') }}</span></a>
                <a href="{{ route('notifications.index') }}" class="side-link {{ request()->routeIs('notifications.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg><span>{{ __('Notifications') }}</span>@if (($unreadCount ?? 0) > 0)<b class="side-badge">{{ $unreadCount }}</b>@endif</a>
                <div class="side-group">{{ __('Account') }}</div>
                <a href="{{ route('profile.show') }}" class="side-link {{ request()->routeIs('profile.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>{{ __('My Profile') }}</span></a>
        @else
                <div class="side-group">{{ __('Overview') }}</div>
                <a href="{{ route('ngo.dashboard') }}" class="side-link {{ request()->routeIs('ngo.dashboard') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg><span>{{ __('Dashboard') }}</span></a>
                <a href="{{ route('ngo.inbox.index') }}" class="side-link {{ request()->routeIs('ngo.inbox.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1z"/></svg><span>{{ __('Inbox') }}</span>@if (($staffUnread ?? 0) > 0)<b class="side-badge">{{ $staffUnread }}</b>@endif</a>
                <div class="side-group">{{ __('Children & Screening') }}</div>
                <a href="{{ route('ngo.children.index') }}" class="side-link {{ request()->routeIs('ngo.children.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2a5 5 0 0 1 5.5 5.8"/></svg><span>{{ __('Children Records') }}</span></a>
                <a href="{{ route('ngo.statistics') }}" class="side-link {{ request()->routeIs('ngo.statistics') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg><span>{{ __('Statistics & Reports') }}</span></a>
                <a href="{{ route('ngo.therapists.index') }}" class="side-link {{ request()->routeIs('ngo.therapists.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8z"/></svg><span>{{ __('Therapists') }}</span></a>
                <div class="side-group">{{ __('Tools') }}</div>
                <a href="{{ route('ngo.questions.index') }}" class="side-link {{ request()->routeIs('ngo.questions.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/></svg><span>{{ __('M-CHAT-R Questions') }}</span></a>
                <a href="{{ route('ngo.notifications.create') }}" class="side-link {{ request()->routeIs('ngo.notifications.*') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4z"/></svg><span>{{ __('Send Notification') }}</span></a>
                <a href="{{ route('ngo.export') }}" class="side-link"><svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18"/></svg><span>{{ __('Export to Excel') }}</span></a>
                <div class="side-group">{{ __('Account') }}</div>
                <a href="{{ route('staff.profile') }}" class="side-link {{ request()->routeIs('staff.profile') ? 'on' : '' }}"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg><span>{{ __('My Profile') }}</span></a>
        @endif
    </nav>
    @php($initials = collect(explode(' ', trim($authUser->displayName ?: $authUser->email)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''))
    <div class="side-user">
        <div class="avatar">{{ $initials }}</div>
        <div class="who"><b>{{ $authUser->displayName ?: $authUser->email }}</b><small>{{ ['parent' => __('Parent'), 'ngo' => __('NGO Staff')][$portal] }}</small></div>
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" title="{{ __('Log out') }}" aria-label="{{ __('Log out') }}"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg></button></form>
    </div>
</aside>
<div class="scrim" onclick="document.body.classList.remove('nav-open')"></div>
<div class="app">
    <header class="topbar">
        <button class="menu-btn" type="button" aria-label="{{ __('Open menu') }}" onclick="document.body.classList.toggle('nav-open')"><svg viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
        <div class="crumb"><span>{{ $portalName }}</span><b>@yield('title', 'AESSS')</b></div>
        <div class="spacer"></div>
        <select aria-label="{{ __('Language') }}" onchange="location.href=this.value" style="width:auto;min-height:34px;padding:4px 10px;font-size:13px">
            <option value="{{ route('language.switch', 'en') }}" @selected(app()->getLocale() === 'en')>{{ __('English') }}</option>
            <option value="{{ route('language.switch', 'ms') }}" @selected(app()->getLocale() === 'ms')>{{ __('Bahasa Melayu') }}</option>
            <option value="{{ route('language.switch', 'zh') }}" @selected(app()->getLocale() === 'zh')>中文</option>
        </select>
        @if ($portal === 'parent')
            <a class="bell" href="{{ route('notifications.index') }}" title="{{ __('Notifications') }}"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>@if (($unreadCount ?? 0) > 0)<b>{{ $unreadCount }}</b>@endif</a>
        @elseif ($portal === 'ngo')
            <a class="bell" href="{{ route('ngo.inbox.index') }}" title="{{ __('Notification inbox') }}"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>@if (($staffUnread ?? 0) > 0)<b>{{ $staffUnread }}</b>@endif</a>
        @endif
        <div class="chip-user"><div class="avatar">{{ $initials }}</div><span>{{ $authUser->displayName ?: $authUser->email }}</span></div>
    </header>
    <main class="@yield('main_class')">
        @if (session('success'))
            <div class="alert ok flash" role="status">{{ session('success') }}<button type="button" class="x" aria-label="{{ __('Close') }}" onclick="this.parentElement.remove()">&times;</button></div>
        @endif
        @if ($errors->has('child'))
            <div class="alert e" role="alert">{{ $errors->first('child') }}</div>
        @endif
        @if (session('verify_link'))
            <div class="alert w">{{ __('Verification link (local testing):') }} <a href="{{ session('verify_link') }}" style="word-break:break-all">{{ session('verify_link') }}</a></div>
        @endif
        @if ($portal === 'parent' && method_exists($authUser, 'isEmailVerified') && ! $authUser->isEmailVerified() && ! request()->routeIs('notifications.*'))
            <div class="banner no-print" role="status">
                <span>{{ __('Please verify your email address (:email) so we can send you screening reminders and NGO messages by email.', ['email' => $authUser->email]) }}</span>
                <form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn sm" type="submit">{{ __('Send verification link') }}</button></form>
            </div>
        @endif
        @yield('content')
        <p class="foot">{{ __('This is a screening tool and not a medical diagnosis.') }}</p>
    </main>
</div>
<script>
    // Small interactions shared by every page.
    document.addEventListener('click', function (e) {
        const row = e.target.closest('tr[data-href]');
        if (row && !e.target.closest('a,button,form,input,select,label')) { location.href = row.dataset.href; }
        const toggle = e.target.closest('[data-dropdown]');
        document.querySelectorAll('.dropdown.open').forEach(function (d) { if (!toggle || d !== toggle.parentElement) d.classList.remove('open'); });
        if (toggle) { e.preventDefault(); toggle.parentElement.classList.toggle('open'); }
    });
    // Filter forms with data-autosubmit apply as soon as a drop-down changes.
    document.addEventListener('change', function (e) {
        const form = e.target.closest('form[data-autosubmit]');
        if (form && e.target.tagName === 'SELECT' && !e.target.hasAttribute('onchange')) form.submit();
    });
    // Tabs inside a [data-tabs] box (parent dashboard: one tab per child).
    document.addEventListener('click', function (e) {
        const tab = e.target.closest('[data-tabs] [data-tab]');
        if (!tab) return;
        const box = tab.closest('[data-tabs]');
        box.querySelectorAll('[data-tab]').forEach(function (t) { t.classList.toggle('on', t === tab); t.setAttribute('aria-selected', t === tab ? 'true' : 'false'); });
        box.querySelectorAll('.child-panel').forEach(function (p) { p.hidden = p.id !== tab.dataset.tab; });
        try { sessionStorage.setItem('aesssChildTab', tab.dataset.tab); } catch (err) {}
    });
    try {
        const saved = sessionStorage.getItem('aesssChildTab');
        const btn = saved && document.querySelector('[data-tabs] [data-tab="' + saved + '"]');
        if (btn) btn.click();
    } catch (err) {}
    // Detailed report: switch the "Risk by group" table between gender, age and state.
    document.addEventListener('click', function (e) {
        const t = e.target.closest('[data-group-tabs] [data-group]');
        if (!t) return;
        e.preventDefault();
        const box = t.closest('[data-group-tabs]');
        box.querySelectorAll('[data-group]').forEach(a => a.classList.toggle('on', a === t));
        box.querySelectorAll('[data-group-panel]').forEach(p => p.hidden = p.dataset.groupPanel !== t.dataset.group);
    });
    // Select-all bulk bars ([data-bulk] = id of the bulk form; ticks use form="that id").
    document.querySelectorAll('[data-bulk]').forEach(function (bar) {
        const formId = bar.dataset.bulk;
        const boxes = () => Array.from(document.querySelectorAll('input[name="ids[]"][form="' + formId + '"]'));
        const all = bar.querySelector('[data-select-all]');
        const count = bar.querySelector('[data-count]');
        function sync() {
            const b = boxes(), n = b.filter(x => x.checked).length;
            count.textContent = n;
            all.checked = n > 0 && n === b.length;
            all.indeterminate = n > 0 && n < b.length;
            bar.querySelectorAll('button[name=action]').forEach(btn => btn.disabled = n === 0);
            b.forEach(x => { const c = x.closest('.selectable'); if (c) c.classList.toggle('selected', x.checked); });
        }
        all.addEventListener('change', function () { boxes().forEach(x => x.checked = all.checked); sync(); });
        document.addEventListener('change', function (e) { if (e.target.matches('input[name="ids[]"][form="' + formId + '"]')) sync(); });
        bar.querySelectorAll('button[data-confirm]').forEach(function (btn) {
            btn.addEventListener('click', function (e) { if (!confirm(btn.dataset.confirm)) e.preventDefault(); });
        });
        sync();
    });
    document.addEventListener('submit', function (e) {
        if (e.defaultPrevented) return;
        const btn = e.target.querySelector('button[type=submit].btn, button:not([type]).btn');
        if (btn) { btn.classList.add('loading'); }
    });
    setTimeout(function () { document.querySelectorAll('.alert.flash').forEach(function (a) { a.style.transition = 'opacity .4s'; a.style.opacity = '0'; setTimeout(function () { a.remove(); }, 400); }); }, 6000);
</script>
</body>
@else
<body class="@hasSection('split') auth-split @endif">
@hasSection('split')
<aside class="split-art" aria-hidden="true">
    <div class="brandrow"><div class="lg">A</div><div><b>{{ __('AESSS') }}</b><small>{{ __('Autism Early Screening Support System') }}</small></div></div>
    <img src="{{ asset('img/login-art.svg') }}" alt="" width="540" height="387">
    <div>
        <blockquote>&ldquo;{{ __('Every child communicates in their own way. Our job is to notice early, and to listen.') }}&rdquo;<span>{{ __('Early screening. Better support.') }}</span></blockquote>
        <div class="dots"><i></i><i></i><i></i></div>
    </div>
</aside>
@endif
<header class="top">
    <div class="logo">A</div>
        <div class="brand">{{ __('AESSS') }}<small>@if (isset($authUser)){{ $authUser->hasRole('NGO_STAFF') ? __('NGO Admin Portal') : __('Parent Portal') }}@else {{ __('Autism Early Screening Support System') }} @endif</small></div>
    <div class="spacer"></div>
    <select aria-label="{{ __('Language') }}" onchange="location.href=this.value" style="width:auto;min-height:34px;padding:4px 10px;font-size:13px">
        <option value="{{ route('language.switch', 'en') }}" @selected(app()->getLocale() === 'en')>{{ __('English') }}</option>
        <option value="{{ route('language.switch', 'ms') }}" @selected(app()->getLocale() === 'ms')>{{ __('Bahasa Melayu') }}</option>
        <option value="{{ route('language.switch', 'zh') }}" @selected(app()->getLocale() === 'zh')>中文</option>
    </select>

</header>
<main class="@yield('main_class')">
    @if (session('success'))
        <div class="alert ok" role="status">{{ session('success') }}</div>
    @endif
    @if (session('verify_link'))
        <div class="alert w">{{ __('Verification link (local testing):') }} <a href="{{ session('verify_link') }}" style="word-break:break-all">{{ session('verify_link') }}</a></div>
    @endif
    @if ($errors->has('child'))
        <div class="alert e" role="alert">{{ $errors->first('child') }}</div>
    @endif
    @yield('content')
</main>
</body>
@endisset
</html>
