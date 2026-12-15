@extends('account.layout')
@section('title', 'Meus pedidos')
@section('content')
<div class="account-head">
    <h1>Meus pedidos</h1>
    <p class="lead">Histórico de compras, status de pagamento e acompanhamento de envio. Pedidos sem pagamento podem ser removidos.</p>
</div>

<div class="account-card">
    @forelse ($orders as $order)
        <div class="order-row-wrap">
            <a class="order-row" href="{{ route('account.orders.show', $order) }}">
                <div>
                    <div class="order-row__id">{{ $order->number }}</div>
                    <div class="order-row__meta">
                        <span>{{ $order->created_at->format('d/m/Y H:i') }}</span>
                        <span>{{ $order->statusLabel() }}</span>
                        @if ($order->payment_method)
                            <span>{{ $order->payment_method === 'pix' ? 'Pix' : 'Cartão' }}</span>
                        @endif
                    </div>
                </div>
                <div class="order-row__side">
                    <span class="badge-soft {{ $order->payment_status === 'paid' ? 'is-paid' : ($order->payment_status === 'waiting' ? 'is-waiting' : ($order->payment_status === 'cancelled' ? 'is-cancelled' : '')) }}">
                        {{ $order->paymentStatusLabel() }}
                    </span>
                    <span class="order-row__total">R$ {{ number_format($order->totalCents() / 100, 2, ',', '.') }}</span>
                </div>
            </a>
            @if ($order->canBeRemovedByCustomer())
                <form method="post" action="{{ route('account.orders.destroy', $order) }}" onsubmit="return confirm('Remover o pedido {{ $order->number }}? Esta ação não pode ser desfeita.')">
                    @csrf
                    @method('DELETE')
                    <button class="order-remove" type="submit">Remover</button>
                </form>
            @endif
        </div>
    @empty
        <div class="empty-state">
            <p>Nenhum pedido ainda.</p>
            <p><a href="/produtos/">Começar a comprar</a></p>
        </div>
    @endforelse
</div>
@endsection
