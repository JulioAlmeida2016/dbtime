<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#315ee8">
    <title>@yield('title', 'Banco de Horas')</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <style>
        :root{--ink:#18253a;--muted:#6a778c;--line:#e5eaf2;--brand:#315ee8;--brand-dark:#2349c7;--brand-pale:#eef2ff;--surface:#fff;--canvas:#f6f8fc;--success:#12936b}
        *{box-sizing:border-box} body{background:var(--canvas);color:var(--ink);font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;font-size:15px;min-height:100vh;line-height:1.5}
        .app-nav{background:#ffffffed;border-bottom:1px solid var(--line);box-shadow:0 1px 14px #17283b08;backdrop-filter:blur(12px)}.app-nav .container{min-height:72px}.navbar-brand{color:var(--ink);font-weight:780;letter-spacing:-.045em;display:flex;align-items:center;gap:.7rem}.navbar-brand:hover{color:var(--ink)}
        .brand-mark{display:grid;place-items:center;width:38px;height:38px;border-radius:12px;background:linear-gradient(140deg,#527eff,#274ad4);box-shadow:0 7px 15px #315ee83b;color:#fff;font-size:17px;font-weight:800}.navbar-nav{gap:.2rem}.app-nav .nav-link{color:#59677c;font-size:.91rem;font-weight:650;padding:.55rem .78rem!important;border-radius:9px}.app-nav .nav-link:hover,.app-nav .nav-link.active{background:var(--brand-pale);color:var(--brand)}
        .navbar-toggler{border:1px solid var(--line);padding:.48rem .67rem}.navbar-toggler:focus{box-shadow:0 0 0 .2rem #315ee826}.navbar-toggler-icon{width:1.2em;height:1.2em;background-image:var(--bs-navbar-toggler-icon-bg)}.user-chip{display:flex;align-items:center;gap:.6rem;color:var(--ink);font-weight:650;font-size:.9rem}.user-avatar{width:34px;height:34px;border-radius:50%;display:grid;place-items:center;background:#eaf0ff;color:var(--brand);font-weight:780}
        main.container{max-width:1320px;padding-top:2.35rem}.page-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:1rem;margin-bottom:1.75rem}.page-heading h1{margin:0;font-size:1.75rem}.page-heading p{color:var(--muted);margin:.4rem 0 0;max-width:720px}h1,h2,h3,h4,h5{color:var(--ink);letter-spacing:-.03em;font-weight:760}
        .card{border:1px solid var(--line);border-radius:18px;background:var(--surface);box-shadow:0 8px 26px #203b5b09}.card h2{letter-spacing:-.02em}.form-label{font-weight:680;color:#405069;font-size:.88rem;margin-bottom:.48rem}.form-control,.form-select{min-height:47px;border:1px solid #d9e1ec;border-radius:11px;color:var(--ink);padding:.7rem .82rem;box-shadow:0 1px 1px #15203503}.form-control::placeholder{color:#9ba6b5}.form-control:focus,.form-select:focus{border-color:#88a2ff;box-shadow:0 0 0 .24rem #315ee819}.form-text{color:var(--muted);font-size:.78rem}.form-control-lg,.form-select-lg{min-height:54px;border-radius:12px;font-size:1rem}.form-control[type="datetime-local"]{letter-spacing:.01em}
        .btn{border-radius:10px;font-weight:680;padding:.62rem 1rem;transition:transform .15s ease,box-shadow .15s ease,background .15s ease}.btn:active{transform:translateY(1px)}.btn-primary{background:var(--brand);border-color:var(--brand);box-shadow:0 5px 12px #315ee82b}.btn-primary:hover{background:var(--brand-dark);border-color:var(--brand-dark);box-shadow:0 7px 16px #315ee83b}.btn-outline-primary{color:var(--brand);border-color:#cbd6ff}.btn-outline-primary:hover{background:var(--brand);border-color:var(--brand)}
        .table{--bs-table-bg:transparent;color:var(--ink);vertical-align:middle;margin:0}.table thead th{color:#778399;font-size:.73rem;text-transform:uppercase;letter-spacing:.065em;font-weight:760;border-bottom-color:var(--line);white-space:nowrap;padding:.7rem}.table td{border-color:#edf0f5;padding:.92rem .7rem}.table-responsive{border-radius:12px}.table tbody tr:last-child td{border-bottom:0}.alert{border:0;border-radius:12px;padding:1rem 1.1rem}.text-secondary{color:var(--muted)!important}.metric-card{padding:1.3rem;height:100%}.metric-label{color:var(--muted);font-size:.86rem;font-weight:650}.metric-value{font-size:1.7rem;line-height:1.2;letter-spacing:-.045em;font-weight:780;margin-top:.55rem}.section-title{display:flex;align-items:center;justify-content:space-between;gap:.75rem;margin-bottom:1.25rem}.section-title h2{margin:0;font-size:1.08rem}
        .entry-card{overflow:hidden}.entry-card-head{padding:1.55rem 1.7rem 1.15rem;background:linear-gradient(112deg,#fbfcff 0%,#f3f6ff 100%);border-bottom:1px solid #e8edfa}.entry-card-head h2{font-size:1.15rem;margin:0 0 .35rem}.entry-card-head p{margin:0;color:var(--muted);font-size:.88rem}.entry-card-body{padding:1.55rem 1.7rem}.field-label{display:flex;align-items:center;justify-content:space-between}.field-label span{font-weight:500;color:var(--muted);font-size:.77rem}.entry-actions{display:flex;align-items:center;gap:1rem;border-top:1px solid var(--line);margin-top:1.65rem;padding-top:1.25rem}.entry-actions .btn{min-width:190px}.status-dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--success);margin-right:.4rem}
        .login-page{background:radial-gradient(circle at 3% 2%,#e3eaff 0,transparent 28rem),radial-gradient(circle at 92% 95%,#dce7ff 0,transparent 28rem),#f6f8fc}.login-page .app-nav{background:transparent;border:0;box-shadow:none}.login-page .app-nav .container{max-width:1220px}.auth-shell{min-height:calc(100vh - 72px);display:flex;align-items:center;padding:2.5rem 0 4rem}.auth-hero{padding:2rem 4rem 2rem 1rem}.auth-eyebrow{color:var(--brand);font-weight:750;font-size:.83rem;text-transform:uppercase;letter-spacing:.1em;margin-bottom:1.15rem}.auth-hero h1{font-size:clamp(2.1rem,4vw,3.35rem);line-height:1.08;max-width:520px;margin-bottom:1.2rem}.auth-hero p{color:var(--muted);font-size:1.06rem;max-width:470px}.auth-points{list-style:none;margin:1.8rem 0 0;padding:0;display:grid;gap:.82rem}.auth-points li{display:flex;align-items:center;gap:.7rem;font-weight:600;color:#465670}.auth-check{display:grid;place-items:center;width:23px;height:23px;border-radius:50%;background:#e5f7f0;color:#09825d;font-size:.76rem;font-weight:800}.auth-card{border:0;border-radius:22px;box-shadow:0 24px 60px #1f3a5a18;padding:2.3rem!important}.auth-card .brand-mark{width:44px;height:44px;border-radius:14px;margin-bottom:1.65rem}.auth-card h2{font-size:1.55rem}.auth-card .form-control{min-height:52px}.auth-card .btn{min-height:52px}.password-field{position:relative}.password-toggle{position:absolute;right:.55rem;top:50%;transform:translateY(-50%);border:0;background:transparent;color:#68758a;font-size:.82rem;font-weight:700;padding:.4rem .55rem}.password-toggle:hover{color:var(--brand)}
        .data-card{overflow:hidden;border-color:#dce4ef;box-shadow:0 14px 35px #233d5b0b}.data-card-head{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:1.5rem 1.7rem;background:linear-gradient(115deg,#fff 10%,#f2f6ff 100%);border-bottom:1px solid #dfe7f5;position:relative}.data-card-head:before{content:"";position:absolute;left:0;top:0;bottom:0;width:4px;background:linear-gradient(#4a75ef,#7d9cff)}.data-card-head h2{font-size:1.2rem;margin:.15rem 0 .28rem}.data-card-head p{margin:0;color:var(--muted);font-size:.88rem}.section-kicker{display:block;color:#5672c4;font-size:.68rem;font-weight:800;letter-spacing:.11em;text-transform:uppercase}.data-count{background:#fff;border:1px solid #dce5f5;border-radius:999px;color:#536784;font-size:.78rem;font-weight:700;padding:.42rem .7rem;white-space:nowrap}.data-table thead th{background:#f7f9fd;border-bottom:1px solid #e0e7f0;color:#62748f;padding:1rem .85rem}.data-table td{padding:1.05rem .85rem}.data-table tbody tr{transition:background .15s ease}.data-table tbody tr:hover{background:#f7f9ff}.data-table tbody tr:hover td{border-color:#e0e8fb}.action-edit{background:#eff4ff!important;border-color:#d8e4ff!important;color:#315ec7!important}.action-edit:hover{background:#dce8ff!important}.action-remove{background:#fff4f3!important;border-color:#ffe0db!important;color:#c55749!important}.action-remove:hover{background:#ffe7e3!important}.role-label{display:inline-block;background:#f0f4fb;border-radius:999px;color:#52627a;font-size:.78rem;font-weight:700;padding:.32rem .58rem}.badge{font-weight:700;letter-spacing:.01em;padding:.42rem .65rem}.modal-content{box-shadow:0 24px 65px #162b4a26}.modal-header{padding:1.5rem 1.5rem 1rem}.modal-body{padding:1.25rem 1.5rem}.modal-footer{padding:.75rem 1.5rem 1.5rem}
        .page-heading{align-items:center}.page-actions{display:flex;align-items:center;justify-content:flex-end;gap:.65rem;flex-wrap:wrap}.page-actions .btn{min-height:43px;display:inline-flex;align-items:center;justify-content:center;gap:.45rem}.page-anchor{scroll-margin-top:1.5rem}.table-actions{display:flex;align-items:center;justify-content:flex-end;gap:.45rem;flex-wrap:wrap}.table-actions form{display:inline-flex;margin:0}.table-actions .btn{min-width:88px;min-height:35px;display:inline-flex;justify-content:center;align-items:center;gap:.35rem;padding:.38rem .65rem}.crud-icon{font-size:1rem;line-height:1}.btn-crud-read{background:#f4f7fc;border-color:#e0e7f1;color:#52627a}.btn-crud-read:hover{background:#eaf0f8;border-color:#d4deeb;color:#33445d}.action-remove{background:#fff4f3!important;border-color:#ffe0db!important;color:#c55749!important}.action-remove:hover{background:#ffe7e3!important}.login-page main.container{max-width:760px;padding-top:1rem;padding-bottom:1rem}.login-page .app-nav .container{max-width:760px}.login-page .auth-shell{min-height:calc(100vh - 145px);display:flex;align-items:center;justify-content:center;padding:1.25rem 0 2.5rem}.login-page .auth-card{width:min(100%, 490px);margin:0 auto;padding:clamp(1.55rem,5vw,2.65rem)!important;border:1px solid #e5eaf2;border-radius:22px;background:#fff;box-shadow:0 24px 70px #1f3a5a16}.login-page .auth-card h1{font-size:1.7rem;letter-spacing:-.04em}.login-page .auth-card .form-label{margin-bottom:.55rem}.login-page .auth-card .form-control{min-height:54px}.login-page .auth-card .btn{min-height:52px}.login-page .auth-intro{max-width:360px}.login-page .auth-eyebrow{margin-bottom:.65rem}.login-page .auth-card .form-check{padding-left:1.7rem}.login-page .auth-card .form-check-input{width:1.05rem;height:1.05rem;margin-left:-1.7rem;margin-top:.17rem}.login-page .auth-card .password-toggle{min-height:40px}.login-page .auth-card .btn:focus-visible,.login-page .password-toggle:focus-visible{outline:3px solid #315ee84d;outline-offset:2px}
        :root{--ink:#1f302c;--muted:#71817c;--line:#e4ece8;--brand:#13966d;--brand-dark:#087653;--brand-pale:#e9f8f1;--canvas:#f5f8f6;--success:#14875f}
        body{background:var(--canvas)}
        .brand-mark{background:linear-gradient(145deg,#35c995,#07805b);box-shadow:0 7px 15px #15966d36}
        .app-nav{background:#fffffff2;border-bottom-color:#e3ece7}
        .app-nav .nav-link:hover,.app-nav .nav-link.active{color:var(--brand-dark)}
        .card{border-radius:21px;box-shadow:0 12px 32px #173a2d0b}
        .btn{border-radius:999px}
        .btn-primary{background:linear-gradient(110deg,#118a64,#19a977);border-color:#118a64;box-shadow:0 6px 15px #128c6730}
        .btn-primary:hover{background:linear-gradient(110deg,#087653,#128c64);border-color:#087653;box-shadow:0 8px 18px #128c6740}
        .btn-outline-primary{color:#10815f;border-color:#a9d8c5}
        .btn-outline-primary:hover{background:#128e67;border-color:#128e67}
        .form-control:focus,.form-select:focus{border-color:#73c9a6;box-shadow:0 0 0 .24rem #15966d1c}
        .form-control:not(textarea),.form-select{border-radius:999px}
        textarea.form-control{border-radius:15px}
        .entry-card-head{background:linear-gradient(112deg,#fbfefc,#eff9f4);border-bottom-color:#e4f0e9}
        .data-card-head{background:linear-gradient(115deg,#fff 10%,#eff9f4 100%);border-bottom-color:#e1eee7}
        .data-card-head:before{background:linear-gradient(#18a978,#74d8ae)}
        .section-kicker{color:#168361}
        .action-edit{background:#eaf7f0!important;border-color:#ccebd9!important;color:#167653!important}
        .action-edit:hover{background:#d9f1e4!important}
        .btn-crud-read{background:#f1f7f4;border-color:#dbe9e2;color:#48645a}
        .btn-crud-read:hover{background:#e5f2eb;border-color:#cce4d7;color:#285942}
        .login-page{position:relative;isolation:isolate;overflow-x:hidden;background:linear-gradient(135deg,#087a58 0%,#21ad7a 52%,#0b805f 100%);color:#fff}
        .login-page:before,.login-page:after{content:"";position:fixed;z-index:-1;border:1px solid #ffffff24;border-radius:50%;pointer-events:none}
        .login-page:before{width:410px;height:410px;left:-145px;top:16%;box-shadow:0 0 0 34px #ffffff08,0 0 0 70px #ffffff06}
        .login-page:after{width:510px;height:510px;right:-190px;bottom:-155px;box-shadow:0 0 0 38px #ffffff08,0 0 0 78px #ffffff06}
        .login-page .app-nav{position:relative;z-index:1;background:transparent;border:0;box-shadow:none}
        .login-page .navbar-brand,.login-page .navbar-brand:hover{color:#fff}
        .login-page .brand-mark{background:#ffffff;color:#10835f;box-shadow:0 7px 18px #064d3c36}
        .login-page .app-nav .small{color:#e3fff2!important}
        .login-page main.container{position:relative;z-index:1}
        .login-page .auth-shell{min-height:calc(100vh - 145px);padding:1.25rem 0 2.5rem}
        .login-page .auth-card{position:relative;overflow:hidden;border:1px solid #ffffffc9;border-radius:27px;background:#fff;box-shadow:0 30px 90px #064d3c42}
        .login-page .auth-card:before{content:"";position:absolute;left:2.65rem;right:2.65rem;top:0;height:5px;border-radius:0 0 999px 999px;background:linear-gradient(90deg,#14a976,#66dfb0)}
        .login-page .auth-card h1{font-size:1.8rem;color:#20332d}
        .login-page .auth-intro{max-width:none}
        .login-page .auth-eyebrow{color:#13835f}
        .login-page .auth-card .form-label{color:#354c43}
        .login-page .auth-input-wrap{position:relative}
        .login-page .auth-input-icon{position:absolute;left:1.15rem;top:50%;width:19px;height:19px;transform:translateY(-50%);color:#5bae89;pointer-events:none}
        .login-page .auth-card .form-control{min-height:56px;padding-left:3rem;border:1.5px solid #bdcbc5;border-radius:999px;background:#fff}
        .login-page .auth-card .form-control:focus{border-color:#35ae7f;box-shadow:0 0 0 .24rem #15966d1c}
        .login-page .auth-card .password-toggle{right:.75rem;color:#13835f}
        .login-page .auth-card .btn-primary{min-height:54px;background:linear-gradient(105deg,#18a976,#3dcc98);border:0;color:#fff;box-shadow:0 9px 20px #15966d32}
        .login-page .auth-card .btn-primary:hover{background:linear-gradient(105deg,#10855f,#25b984)}
        .login-page .auth-card .form-check-label{color:#63766d!important}
        .login-page .auth-card .form-check-input:checked{background-color:#15966d;border-color:#15966d}
        .login-page .auth-card .btn:focus-visible,.login-page .password-toggle:focus-visible{outline:3px solid #13966d59;outline-offset:2px}
        .login-page .auth-shell+.text-center{color:#e6fff3!important}
        .form-label{display:block;width:100%;margin-bottom:.6rem}
        .form-control,.form-select{display:block;width:100%}
        .field-label .form-label{width:auto}
        .login-page main.container{min-height:calc(100vh - 72px);display:flex;flex-direction:column;justify-content:center;padding-top:1.5rem;padding-bottom:1.5rem!important}
        .login-page .auth-shell{width:100%;min-height:unset;padding:0}
        .user-menu-trigger{font-family:inherit;border:0;background:transparent;padding:.35rem .5rem}
        .user-menu-trigger:focus-visible{outline:3px solid #13966d59;outline-offset:2px}
        .table-responsive{-webkit-overflow-scrolling:touch;overscroll-behavior-x:contain}
        .table-actions{flex-wrap:nowrap;white-space:nowrap;align-items:center}
        .table-actions form{flex:0 0 auto}
        .table-actions .btn{min-width:96px;min-height:42px;padding:.4rem .55rem;white-space:nowrap}
        .password-change-card{width:100%;max-width:760px;margin:0 auto}
        .password-change-card .password-toggle{min-height:40px}
        .login-page{display:flex;flex-direction:column;min-height:100vh;min-height:100dvh}
        .login-page .app-nav{flex:0 0 auto}
        .login-page main.container{flex:1 0 auto;width:100%;min-height:0;align-items:center;padding:clamp(1rem,3vh,2rem) 1rem!important}
        .login-page .auth-shell{flex:1 0 auto;min-height:0;align-items:center;justify-content:center;padding:0}
        .login-page .auth-shell>.w-100{width:min(100%,490px)!important}
        .login-page .auth-card{width:100%;max-width:490px}
        @media(max-width:991.98px){.app-nav .navbar-collapse{padding:.6rem 0 1rem}.app-nav .navbar-nav{padding:.5rem 0}.app-nav .nav-link{padding:.65rem .8rem!important}main.container{padding-top:1.45rem}.auth-shell{min-height:auto;padding:1.8rem 0 3.5rem}.auth-hero{padding:1rem 1rem 2.3rem}.auth-hero h1{max-width:650px}.entry-card-head,.entry-card-body{padding-left:1.35rem;padding-right:1.35rem}}
        @media(max-width:575.98px){main.container{padding-top:1.15rem}.page-heading{display:block;margin-bottom:1.25rem}.page-heading .btn{margin-top:1rem}.page-actions{justify-content:flex-start}.page-actions .btn{flex:1 1 auto}.table-actions{justify-content:flex-start}.table-actions .btn{min-width:82px}.card{border-radius:15px}.metric-card{padding:1rem}.metric-value{font-size:1.45rem}.table td{padding:.72rem .55rem;font-size:.9rem}.entry-card-head,.entry-card-body{padding:1.25rem 1rem}.entry-actions{display:block;margin-top:1.35rem}.entry-actions .btn{width:100%;margin-bottom:.8rem}.auth-hero{padding:1.2rem .35rem 2rem}.auth-hero h1{font-size:2.1rem}.auth-card{padding:1.65rem!important;border-radius:18px}.login-page main.container{min-height:calc(100vh - 72px);padding-top:1rem;padding-bottom:1rem!important}.login-page .auth-shell{min-height:unset;padding:0}.login-page .auth-card{border-radius:18px}.data-card-head{align-items:flex-start;padding:1.25rem 1rem}.data-count{margin-top:.2rem}.data-table td,.data-table thead th{padding:.8rem .65rem}}
        @media(max-width:575.98px){.table-actions .btn{min-width:92px;min-height:44px}.login-page main.container{min-height:0;padding-left:.85rem!important;padding-right:.85rem!important}.login-page .auth-shell{align-items:center}.login-page .auth-card{padding:1.45rem!important}.password-change-card .entry-actions .btn{width:100%}}
        @media(max-height:600px) and (max-width:767.98px){.login-page main.container{justify-content:flex-start}.login-page .auth-shell{align-items:flex-start}}
        @media print{.app-nav,.no-print,form,.btn{display:none!important}body{background:#fff}.card{box-shadow:none}}
    </style>
</head>
<body class="@yield('body_class')">
<nav class="navbar navbar-expand-lg app-nav" data-bs-theme="light">
    <div class="container">
        @auth
            <a class="navbar-brand" href="{{ auth()->user()->role === 'employee' ? route('employee.portal') : route('dashboard') }}"><span class="brand-mark">B</span><span>Banco<span class="text-primary">+</span></span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavigation" aria-controls="mainNavigation" aria-expanded="false" aria-label="Abrir menu"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="mainNavigation"><div class="navbar-nav me-auto ms-lg-3">
                @if(auth()->user()->role === 'employee')<a class="nav-link {{ request()->routeIs('employee.portal') ? 'active' : '' }}" href="{{ route('employee.portal') }}">Meu banco</a><a class="nav-link {{ request()->routeIs('employee.reports.*') ? 'active' : '' }}" href="{{ route('employee.reports.index') }}">Meu relatório</a>
                @else
                    <a class="nav-link {{ request()->routeIs('dashboard*') ? 'active' : '' }}" href="{{ route('dashboard') }}">Painel</a><a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">Relatórios</a><a class="nav-link {{ request()->routeIs('compensations.*') ? 'active' : '' }}" href="{{ route('compensations.index') }}">Compensações</a><a class="nav-link {{ request()->routeIs('employees.*') ? 'active' : '' }}" href="{{ route('employees.index') }}">Colaboradores</a><a class="nav-link {{ request()->routeIs('sessions.*') ? 'active' : '' }}" href="{{ route('sessions.index') }}">Lançar horas</a>
                @endif
                @if(auth()->user()->role === 'admin')<a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">Usuários</a><a class="nav-link {{ request()->routeIs('holidays.*') ? 'active' : '' }}" href="{{ route('holidays.index') }}">Feriados</a>@endif
            </div><div class="d-flex align-items-center gap-3 mt-3 mt-lg-0"><div class="dropdown"><button type="button" class="user-chip user-menu-trigger dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><span class="user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><span class="d-none d-sm-inline">{{ auth()->user()->name }}</span></button><ul class="dropdown-menu dropdown-menu-end"><li><a class="dropdown-item" href="{{ route('profile.edit') }}">Meu perfil</a></li><li><a class="dropdown-item" href="{{ route('password.edit') }}">Alterar senha</a></li></ul></div><form method="post" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-secondary btn-sm">Sair</button></form></div></div>
        @else
            <a class="navbar-brand" href="{{ route('login') }}"><span class="brand-mark">B</span><span>Banco<span class="text-primary">+</span></span></a>
            <span class="small text-secondary d-none d-sm-inline">Gestão simples de banco de horas</span>
        @endauth
    </div>
</nav>
<main class="container pb-5">
    @if(session('status'))<div class="alert alert-success mb-4">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger mb-4"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
<script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script>
    document.querySelectorAll('[data-password-toggle]').forEach(button => {
        button.addEventListener('click', function () {
            const field = document.getElementById(this.dataset.passwordTarget);
            const showing = field.type === 'text';
            field.type = showing ? 'password' : 'text';
            this.textContent = showing ? 'Mostrar' : 'Ocultar';
            this.setAttribute('aria-label', showing ? 'Mostrar senha' : 'Ocultar senha');
        });
    });
</script>
@stack('scripts')
</body>
</html>
