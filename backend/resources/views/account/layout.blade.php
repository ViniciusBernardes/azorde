<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Minha conta') — AZORDE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/css/styles.css">
    <style>
        .account {
            width: min(1080px, calc(100% - 2rem));
            margin: 2.25rem auto 4.5rem;
            display: grid;
            gap: 1.75rem;
        }
        @media (min-width: 860px) {
            .account:has(.account-nav) {
                grid-template-columns: 240px minmax(0, 1fr);
                align-items: start;
            }
        }
        .account-nav {
            background: linear-gradient(180deg, #fffcf8 0%, #f8f3eb 100%);
            border: 1px solid var(--line);
            padding: 1.15rem .9rem 1rem;
            position: sticky;
            top: 5.5rem;
        }
        .account-nav__user {
            display: grid;
            grid-template-columns: 42px 1fr;
            gap: .7rem;
            align-items: center;
            padding: .35rem .45rem 1rem;
            margin-bottom: .35rem;
            border-bottom: 1px solid var(--line);
        }
        .account-nav__avatar {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: #243028;
            color: #f6f3ee;
            font-family: var(--display);
            font-size: 1.15rem;
            font-weight: 500;
        }
        .account-nav__name {
            margin: 0;
            font-weight: 500;
            font-size: .95rem;
            line-height: 1.25;
            word-break: break-word;
        }
        .account-nav__email {
            margin: .15rem 0 0;
            font-size: .78rem;
            color: var(--soft);
            word-break: break-all;
        }
        .account-nav__label {
            font-size: .68rem;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: var(--soft);
            margin: .85rem .55rem .4rem;
        }
        .account-nav__label:first-of-type { margin-top: .25rem; }
        .account-nav a,
        .account-nav button {
            display: flex;
            align-items: center;
            gap: .65rem;
            width: 100%;
            text-align: left;
            background: none;
            border: 0;
            padding: .68rem .6rem;
            font: inherit;
            font-size: .94rem;
            color: var(--ink);
            cursor: pointer;
            text-decoration: none;
            border-radius: 4px;
            transition: background .15s ease, color .15s ease;
        }
        .account-nav a svg,
        .account-nav button svg {
            width: 18px;
            height: 18px;
            flex: 0 0 auto;
            opacity: .72;
        }
        .account-nav a:hover,
        .account-nav button:hover { background: rgba(181, 129, 90, .1); }
        .account-nav a.is-active {
            color: var(--btn);
            font-weight: 500;
            background: rgba(181, 129, 90, .14);
            box-shadow: inset 2px 0 0 var(--btn);
        }
        .account-nav a.is-active svg { opacity: 1; }
        .account-nav__logout {
            margin-top: .75rem;
            padding-top: .65rem;
            border-top: 1px solid var(--line);
        }
        .account-nav__logout button { color: var(--muted); }
        .account-nav__logout button:hover { color: #8a3b2c; background: #faf0ed; }
        .account-main { min-width: 0; }
        .account-head { margin-bottom: 1.35rem; }
        .account-head h1 {
            font-family: var(--display);
            font-weight: 500;
            font-size: clamp(2rem, 3vw, 2.55rem);
            line-height: 1.15;
            margin: 0 0 .35rem;
        }
        .account-head .lead { color: var(--muted); margin: 0; max-width: 38rem; }
        .account-card {
            background: var(--paper);
            border: 1px solid var(--line);
            padding: 1.25rem 1.35rem;
            margin-bottom: 1rem;
        }
        .account-card h2 {
            font-family: var(--display);
            font-weight: 500;
            font-size: 1.45rem;
            margin: 0 0 1rem;
        }
        .account-card__head {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .account-card__head h2 { margin: 0; }
        .account-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .75rem;
            margin-bottom: 1.25rem;
        }
        @media (max-width: 640px) {
            .account-stats { grid-template-columns: 1fr; }
        }
        .account-stat {
            background: var(--paper);
            border: 1px solid var(--line);
            padding: 1rem 1.1rem;
        }
        .account-stat strong {
            display: block;
            font-family: var(--display);
            font-size: 1.7rem;
            font-weight: 500;
            line-height: 1;
            margin-bottom: .35rem;
        }
        .account-stat span {
            font-size: .82rem;
            color: var(--muted);
            letter-spacing: .02em;
        }
        .order-row {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: .75rem 1.25rem;
            padding: 1rem 0;
            border-bottom: 1px solid var(--line);
            text-decoration: none;
            color: inherit;
            align-items: center;
            transition: background .15s ease;
        }
        .order-row-wrap {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: .75rem;
            align-items: center;
            padding: .35rem 0;
            border-bottom: 1px solid var(--line);
        }
        .order-row-wrap:last-child { border-bottom: 0; }
        .order-row-wrap .order-row {
            padding: .65rem 0;
            border-bottom: 0;
        }
        .order-row:last-child { border-bottom: 0; }
        .order-row:hover { background: rgba(181, 129, 90, .04); }
        .order-remove {
            font: inherit;
            font-size: .8rem;
            color: var(--muted);
            background: none;
            border: 1px solid var(--line);
            padding: .45rem .65rem;
            cursor: pointer;
            white-space: nowrap;
        }
        .order-remove:hover {
            color: #8a3b2c;
            border-color: #e8cfc8;
            background: #faf0ed;
        }
        .order-row__meta {
            display: flex;
            flex-wrap: wrap;
            gap: .35rem .85rem;
            font-size: .88rem;
            color: var(--muted);
            margin-top: .25rem;
        }
        .order-row__id {
            font-weight: 500;
            letter-spacing: .02em;
        }
        .order-row__total {
            font-family: var(--display);
            font-size: 1.35rem;
            font-weight: 500;
            text-align: right;
        }
        .order-row__side {
            display: grid;
            gap: .4rem;
            justify-items: end;
        }
        .pill,
        .badge-soft {
            display: inline-flex;
            align-items: center;
            font-size: .72rem;
            letter-spacing: .06em;
            text-transform: uppercase;
            font-weight: 500;
            padding: .28rem .55rem;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--muted);
            white-space: nowrap;
        }
        .badge-soft.is-paid,
        .badge-soft.is-delivered { color: #2f6b4f; border-color: #c9dfd1; background: #eef6f1; }
        .badge-soft.is-waiting,
        .badge-soft.is-preparing { color: #8a5a2b; border-color: #ead7c0; background: #faf4ec; }
        .badge-soft.is-cancelled { color: #8a3b2c; border-color: #e8cfc8; background: #faf0ed; }
        .status-line {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            padding: .85rem 0;
            border-bottom: 1px solid var(--line);
        }
        .status-line:last-child { border-bottom: 0; }
        .order-item {
            display: grid;
            grid-template-columns: 64px 1fr auto;
            gap: .9rem;
            align-items: center;
            padding: .9rem 0;
            border-bottom: 1px solid var(--line);
        }
        .order-item:last-of-type { border-bottom: 0; }
        .order-item img {
            width: 64px;
            height: 64px;
            object-fit: cover;
            background: #efe8de;
        }
        .order-item__name { font-weight: 500; margin: 0 0 .15rem; }
        .order-item__meta { margin: 0; font-size: .86rem; color: var(--muted); }
        .order-totals { margin-top: .35rem; }
        .order-totals .status-line { padding: .55rem 0; }
        .order-totals .is-total {
            margin-top: .35rem;
            padding-top: .85rem;
            border-top: 1px solid var(--ink);
            border-bottom: 0;
            font-family: var(--display);
            font-size: 1.25rem;
        }
        .order-actions {
            display: flex;
            flex-wrap: wrap;
            gap: .65rem;
            margin-top: 1.1rem;
        }
        .btn-outline {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: .7rem 1.05rem;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink);
            font: inherit;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-outline:hover { border-color: var(--btn); color: var(--btn); }
        .timeline { list-style: none; margin: 0; padding: 0; }
        .timeline li {
            position: relative;
            padding: .85rem 0 .85rem 1.15rem;
            border-bottom: 1px solid var(--line);
        }
        .timeline li:last-child { border-bottom: 0; }
        .timeline li::before {
            content: "";
            position: absolute;
            left: 0;
            top: 1.15rem;
            width: .45rem;
            height: .45rem;
            border-radius: 50%;
            background: var(--btn);
        }
        .timeline strong { display: block; margin-bottom: .15rem; }
        .timeline small { color: var(--soft); }
        .ok {
            background: #eef6f1;
            color: #2f6b4f;
            border: 1px solid #c9dfd1;
            padding: .75rem .95rem;
            margin-bottom: 1rem;
        }
        .empty-state {
            text-align: center;
            padding: 2rem 1rem;
            color: var(--muted);
        }
        .empty-state a { color: var(--btn); font-weight: 500; }
        label { display: block; font-size: .82rem; margin: .7rem 0 .25rem; }
        input, textarea, select {
            width: 100%;
            padding: .7rem .8rem;
            border: 1px solid var(--line);
            background: #fff;
            font: inherit;
        }
        .error { color: #8a3b2c; font-size: .88rem; }
        .detail-grid {
            display: grid;
            gap: 1rem;
        }
        @media (min-width: 720px) {
            .detail-grid { grid-template-columns: 1.4fr .9fr; align-items: start; }
        }
        .muted { color: var(--muted); }
        .soft { color: var(--soft); font-size: .86rem; }
    </style>
    @stack('head')
</head>
<body>
    <header class="header">
        <div class="header__bar">
            <a class="brand" href="/"><img src="/assets/logo-azorde-estudio.png" alt="AZORDE Estúdio"></a>
            <nav class="nav"><ul>
                <li><a href="/">Início</a></li>
                <li><a href="/produtos/">Peças</a></li>
                <li><a href="/oficinas/">Oficinas</a></li>
                <li><a href="/conta">Conta</a></li>
                <li><a href="/carrinho/">Carrinho</a></li>
            </ul></nav>
        </div>
    </header>
    <main class="account">
        @auth
        @php
            $navName = auth()->user()->name;
            $navInitial = mb_strtoupper(mb_substr(trim($navName), 0, 1));
        @endphp
        <aside class="account-nav">
            <div class="account-nav__user">
                <div class="account-nav__avatar" aria-hidden="true">{{ $navInitial }}</div>
                <div>
                    <p class="account-nav__name">{{ $navName }}</p>
                    <p class="account-nav__email">{{ auth()->user()->email }}</p>
                </div>
            </div>

            <p class="account-nav__label">Navegação</p>
            <a class="{{ request()->routeIs('account.home') ? 'is-active' : '' }}" href="{{ route('account.home') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1v-9.5Z"/></svg>
                Visão geral
            </a>
            <a class="{{ request()->routeIs('account.orders*') ? 'is-active' : '' }}" href="{{ route('account.orders') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M7 7h13l-1.4 8.2a2 2 0 0 1-2 1.6H9.2a2 2 0 0 1-2-1.7L6 4H3"/><circle cx="10" cy="20" r="1.2"/><circle cx="17" cy="20" r="1.2"/></svg>
                Meus pedidos
            </a>
            <a class="{{ request()->routeIs('account.favorites') ? 'is-active' : '' }}" href="{{ route('account.favorites') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M12 20s-7-4.4-7-9.2A3.8 3.8 0 0 1 12 7.2a3.8 3.8 0 0 1 7 3.6C19 15.6 12 20 12 20Z"/></svg>
                Favoritos
            </a>
            <a class="{{ request()->routeIs('account.notices') ? 'is-active' : '' }}" href="{{ route('account.notices') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M6 9a6 6 0 1 1 12 0c0 7 3 7 3 7H3s3 0 3-7"/><path d="M10 19a2 2 0 0 0 4 0"/></svg>
                Avisos
            </a>

            <p class="account-nav__label">Conta</p>
            <a class="{{ request()->routeIs('account.profile') ? 'is-active' : '' }}" href="{{ route('account.profile') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 19.5c1.8-3.2 4.1-4.5 7-4.5s5.2 1.3 7 4.5"/></svg>
                Meus dados
            </a>
            <form class="account-nav__logout" method="post" action="{{ route('account.logout') }}">
                @csrf
                <button type="submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M10 7V5a2 2 0 0 1 2-2h7v18h-7a2 2 0 0 1-2-2v-2"/><path d="M4 12h11"/><path d="m12 8 4 4-4 4"/></svg>
                    Sair
                </button>
            </form>
        </aside>
        @endauth
        <div class="account-main">
            @if (session('status'))<div class="ok">{{ session('status') }}</div>@endif
            @yield('content')
        </div>
    </main>
    @if (session('clear_cart'))
    <script>
        localStorage.removeItem("azorde-cart");
        sessionStorage.removeItem("azorde-frete");
    </script>
    @endif
</body>
</html>
