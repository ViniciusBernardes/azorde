@extends('account.layout')
@section('title', 'Pedido '.$order->number)
@section('content')
<div class="account-head">
    <p class="soft" style="margin:0 0 .35rem">Pedido</p>
    <h1>{{ $order->number }}</h1>
    <p class="lead">
        Realizado em {{ $order->created_at->format('d/m/Y \à\s H:i') }}
        · {{ $order->statusLabel() }}
    </p>
</div>

<div class="order-actions" style="margin-top:0;margin-bottom:1.25rem">
    <span class="badge-soft {{ $order->payment_status === 'paid' ? 'is-paid' : 'is-waiting' }}">{{ $order->paymentStatusLabel() }}</span>
    @if ($order->payment_method)
        <span class="badge-soft">{{ $order->payment_method === 'pix' ? 'Pix' : 'Cartão' }}</span>
    @endif
    @if ($order->payment_status !== 'paid')
        <a class="btn" href="{{ route('account.orders.pay', $order) }}">Concluir pagamento</a>
        @if ($order->canBeRemovedByCustomer())
            <form method="post" action="{{ route('account.orders.destroy', $order) }}" style="display:inline" onsubmit="return confirm('Remover este pedido não concluído?')">
                @csrf
                @method('DELETE')
                <button class="btn-outline" type="submit" style="color:#8a3b2c;border-color:#e8cfc8">Remover pedido</button>
            </form>
        @endif
    @else
        <a class="btn" href="{{ route('account.orders.receipt', $order) }}">Ver recibo</a>
        <a class="btn-outline" href="{{ route('account.orders.receipt', $order) }}" target="_blank" rel="noopener">Imprimir recibo</a>
    @endif
</div>

@if ($order->tracking_code)
    <div class="account-card">
        <h2>Rastreio</h2>
        <p style="margin:0;font-family:var(--display);font-size:1.4rem">{{ $order->tracking_code }}</p>
    </div>
@endif

<div class="detail-grid">
    <div class="account-card">
        <h2>Itens</h2>
        @foreach ($order->items as $item)
            <div class="order-item">
                @if ($item->image)
                    <img src="{{ $item->image }}" alt="{{ $item->name }}">
                @else
                    <div style="width:64px;height:64px;background:#efe8de"></div>
                @endif
                <div>
                    <p class="order-item__name">{{ $item->name }}</p>
                    <p class="order-item__meta">{{ $item->qty }} × R$ {{ number_format($item->unit_price_cents / 100, 2, ',', '.') }}</p>
                </div>
                <strong>R$ {{ number_format($item->unit_price_cents * $item->qty / 100, 2, ',', '.') }}</strong>
            </div>
        @endforeach

        <div class="order-totals">
            <div class="status-line"><span>Subtotal</span><span>R$ {{ number_format($order->subtotal_cents / 100, 2, ',', '.') }}</span></div>
            <div class="status-line"><span>Frete {{ $order->shipping_name ?: '' }}</span><span>R$ {{ number_format($order->shipping_cents / 100, 2, ',', '.') }}</span></div>
            @if ($order->discount_cents)
                <div class="status-line"><span>Desconto Pix</span><span>- R$ {{ number_format($order->discount_cents / 100, 2, ',', '.') }}</span></div>
            @endif
            <div class="status-line is-total"><strong>Total</strong><strong>R$ {{ number_format($order->totalCents() / 100, 2, ',', '.') }}</strong></div>
        </div>

        <div class="order-actions">
            <button class="btn" type="button" id="reorder">Comprar de novo</button>
            <a class="btn-outline" href="{{ route('account.orders') }}">Voltar aos pedidos</a>
        </div>
    </div>

    <div>
        <div class="account-card">
            <h2>Entrega</h2>
            <p style="margin:0 0 .35rem">{{ $order->address }}</p>
            <p class="muted" style="margin:0">CEP {{ $order->cep }}</p>
            @if ($order->phone)
                <p class="muted" style="margin:.65rem 0 0">Contato: {{ $order->phone }}</p>
            @endif
            @if ($order->paid_at)
                <p class="soft" style="margin:.85rem 0 0">Pago em {{ $order->paid_at->format('d/m/Y H:i') }}</p>
            @endif
        </div>

        <div class="account-card">
            <h2>Acompanhamento</h2>
            <ol class="timeline">
                @forelse ($order->events as $event)
                    <li>
                        <strong>{{ \App\Models\Order::STATUSES[$event->status] ?? $event->status }}</strong>
                        {{ $event->message }}
                        <br><small>{{ $event->created_at->format('d/m/Y H:i') }}</small>
                    </li>
                @empty
                    <li class="muted">Sem eventos ainda.</li>
                @endforelse
            </ol>
        </div>
    </div>
</div>

<script>
    document.getElementById("reorder").addEventListener("click", function () {
        var incoming = @json($order->items->map(fn ($item) => ['id' => (string) $item->product_id, 'qty' => $item->qty])->filter(fn ($item) => $item['id'] !== '')->values());
        var current = [];
        try { current = JSON.parse(localStorage.getItem("azorde-cart") || "[]"); } catch (e) {}
        incoming.forEach(function (item) {
            if (!item.id) return;
            var found = current.filter(function (row) { return String(row.id) === String(item.id); })[0];
            if (found) found.qty += item.qty;
            else current.push({ id: String(item.id), qty: item.qty });
        });
        localStorage.setItem("azorde-cart", JSON.stringify(current));
        window.location = "/carrinho/";
    });
</script>
@endsection
