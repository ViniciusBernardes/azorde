<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recibo {{ $order->number }} — AZORDE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #4e483f;
            --muted: #746c62;
            --soft: #9a9186;
            --line: #e4ddd2;
            --btn: #b5815a;
            --paper: #fffcf8;
            --bg: #f6f3ee;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font-family: "Outfit", system-ui, sans-serif;
            font-size: 15px;
            line-height: 1.55;
        }
        .toolbar {
            width: min(760px, calc(100% - 2rem));
            margin: 1.25rem auto 0;
            display: flex;
            gap: .65rem;
            justify-content: flex-end;
        }
        .toolbar a, .toolbar button {
            font: inherit;
            font-weight: 500;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink);
            padding: .55rem .9rem;
            cursor: pointer;
            text-decoration: none;
        }
        .toolbar .primary {
            background: var(--btn);
            border-color: var(--btn);
            color: #fff;
        }
        .receipt {
            width: min(760px, calc(100% - 2rem));
            margin: 1rem auto 3rem;
            background: var(--paper);
            border: 1px solid var(--line);
            padding: 2.25rem 2rem 2rem;
        }
        .receipt__top {
            display: flex;
            justify-content: space-between;
            gap: 1.5rem;
            align-items: flex-start;
            padding-bottom: 1.35rem;
            border-bottom: 1px solid var(--line);
        }
        .receipt__brand img { width: 140px; height: auto; }
        .receipt__title {
            text-align: right;
        }
        .receipt__title h1 {
            font-family: "Cormorant Garamond", Georgia, serif;
            font-weight: 500;
            font-size: 2rem;
            margin: 0 0 .25rem;
        }
        .receipt__title p { margin: 0; color: var(--muted); font-size: .92rem; }
        .receipt__meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.25rem;
            padding: 1.35rem 0;
            border-bottom: 1px solid var(--line);
        }
        @media (max-width: 640px) {
            .receipt__top, .receipt__meta { grid-template-columns: 1fr; display: grid; }
            .receipt__title { text-align: left; }
        }
        .receipt__meta h2 {
            font-size: .72rem;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--soft);
            font-weight: 500;
            margin: 0 0 .45rem;
        }
        .receipt__meta p { margin: 0 0 .2rem; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 1.35rem 0 0;
        }
        th {
            text-align: left;
            font-size: .72rem;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--soft);
            font-weight: 500;
            padding: 0 0 .55rem;
            border-bottom: 1px solid var(--line);
        }
        th:last-child, td:last-child { text-align: right; }
        td {
            padding: .75rem 0;
            border-bottom: 1px solid var(--line);
            vertical-align: top;
        }
        .qty { color: var(--muted); white-space: nowrap; padding-right: 1rem; }
        .totals {
            width: min(280px, 100%);
            margin-left: auto;
            margin-top: 1rem;
        }
        .totals div {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            padding: .35rem 0;
            color: var(--muted);
        }
        .totals .grand {
            margin-top: .45rem;
            padding-top: .7rem;
            border-top: 1px solid var(--ink);
            color: var(--ink);
            font-family: "Cormorant Garamond", Georgia, serif;
            font-size: 1.45rem;
        }
        .stamp {
            display: inline-block;
            margin-top: 1.5rem;
            padding: .45rem .7rem;
            border: 1px solid #c9dfd1;
            background: #eef6f1;
            color: #2f6b4f;
            font-size: .78rem;
            letter-spacing: .06em;
            text-transform: uppercase;
            font-weight: 500;
        }
        .receipt__foot {
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid var(--line);
            color: var(--soft);
            font-size: .86rem;
        }
        .receipt__foot p { margin: 0 0 .25rem; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .receipt {
                width: 100%;
                margin: 0;
                border: 0;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('account.orders.show', $order) }}">Voltar ao pedido</a>
        <button class="primary" type="button" onclick="window.print()">Imprimir / salvar PDF</button>
    </div>

    <article class="receipt">
        <header class="receipt__top">
            <div class="receipt__brand">
                <img src="/assets/logo-azorde-estudio.png" alt="AZORDE Estúdio">
                <p style="margin:.65rem 0 0;color:var(--muted);white-space:pre-line">{{ $studioAddress }}</p>
            </div>
            <div class="receipt__title">
                <h1>Recibo</h1>
                <p>{{ $order->number }}</p>
                <p>{{ optional($order->paid_at ?? $order->created_at)->format('d/m/Y H:i') }}</p>
            </div>
        </header>

        <section class="receipt__meta">
            <div>
                <h2>Cliente</h2>
                <p><strong>{{ $order->user->name }}</strong></p>
                <p>{{ $order->user->email }}</p>
                @if ($order->phone)<p>{{ $order->phone }}</p>@endif
            </div>
            <div>
                <h2>Entrega</h2>
                <p>{{ $order->address }}</p>
                <p>CEP {{ $order->cep }}</p>
                <p style="margin-top:.65rem">
                    Pagamento:
                    {{ $order->payment_method === 'pix' ? 'Pix' : ($order->payment_method === 'card' ? 'Cartão' : '—') }}
                    · {{ $order->paymentStatusLabel() }}
                </p>
            </div>
        </section>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qtd</th>
                    <th>Valor</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->name }}</td>
                        <td class="qty">{{ $item->qty }}</td>
                        <td>R$ {{ number_format($item->unit_price_cents * $item->qty / 100, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div><span>Subtotal</span><span>R$ {{ number_format($order->subtotal_cents / 100, 2, ',', '.') }}</span></div>
            <div><span>Frete {{ $order->shipping_name ?: '' }}</span><span>R$ {{ number_format($order->shipping_cents / 100, 2, ',', '.') }}</span></div>
            @if ($order->discount_cents)
                <div><span>Desconto</span><span>- R$ {{ number_format($order->discount_cents / 100, 2, ',', '.') }}</span></div>
            @endif
            <div class="grand"><span>Total</span><span>R$ {{ number_format($order->totalCents() / 100, 2, ',', '.') }}</span></div>
        </div>

        @if ($order->payment_status === 'paid')
            <div class="stamp">Pagamento confirmado</div>
        @endif

        <footer class="receipt__foot">
            <p>AZORDE Estúdio · {{ $studioEmail }}</p>
            @if ($studioWhatsapp)
                <p>WhatsApp {{ $studioWhatsapp }}</p>
            @endif
            <p>Documento gerado automaticamente. Guarde para sua referência.</p>
        </footer>
    </article>
</body>
</html>
