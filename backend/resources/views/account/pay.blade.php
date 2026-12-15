@extends('account.layout')
@section('title', 'Pagar '.$order->number)
@section('content')
@php
    $autoPayUrl = session('payment_url');
    $payUrl = $autoPayUrl ?: $order->payment_url;
@endphp
<h1>Pagamento · {{ $order->number }}</h1>
<p class="pill">{{ $order->paymentStatusLabel() }}</p>
@if (session('status'))
    <p class="error">{{ session('status') }}</p>
@endif

<div class="account-card">
    <div class="status-line"><span>Subtotal</span><span>R$ {{ number_format($order->subtotal_cents / 100, 2, ',', '.') }}</span></div>
    <div class="status-line"><span>Frete</span><span>R$ {{ number_format($order->shipping_cents / 100, 2, ',', '.') }}</span></div>
    @if ($order->discount_cents && $order->payment_method === 'pix')
        <div class="status-line"><span>Desconto Pix (est.)</span><span>- R$ {{ number_format($order->discount_cents / 100, 2, ',', '.') }}</span></div>
    @endif
    <div class="status-line"><strong>Total</strong><strong>R$ {{ number_format($order->totalCents() / 100, 2, ',', '.') }}</strong></div>
</div>

@if ($order->payment_status === 'paid')
    <div class="account-card">
        <p class="lead">Pagamento confirmado{{ $order->paid_at ? ' em '.$order->paid_at->format('d/m/Y H:i') : '' }}.</p>
        <a class="btn" href="{{ route('account.orders.show', $order) }}">Ver pedido</a>
    </div>
@else
    <div class="account-card">
        <p class="lead">O pagamento é feito no checkout seguro da InfinitePay (Pix ou cartão).</p>
        @if ($payUrl)
            <a class="btn" id="open-pay" href="{{ $payUrl }}">{{ $autoPayUrl ? 'Abrindo InfinitePay…' : 'Abrir checkout InfinitePay' }}</a>
        @else
            <p class="error">Link de pagamento indisponível. Finalize o pedido novamente.</p>
        @endif
        <p class="lead" style="margin-top:1rem" id="pay-wait">Aguardando confirmação…</p>
    </div>
@endif

<script>
    (function () {
        @if ($autoPayUrl && $order->payment_status !== 'paid')
        // Só redireciona na 1ª ida (flash). No retorno da InfinitePay ficamos aqui.
        window.location = @json($autoPayUrl);
        return;
        @endif

        @if ($order->payment_status !== 'paid')
        var tries = 0;
        var timer = setInterval(function () {
            tries += 1;
            var qs = window.location.search || "";
            fetch(@json(route('account.orders.payment', $order)) + qs, { headers: { Accept: "application/json" } })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (data && data.paymentStatus === "paid") {
                        clearInterval(timer);
                        window.location.reload();
                    }
                })
                .catch(function () {});
            if (tries >= 60) clearInterval(timer);
        }, 4000);
        @endif
    })();
</script>
@endsection
