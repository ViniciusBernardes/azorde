@extends('account.layout')
@section('title', 'Minha conta')
@section('content')
<div class="account-head">
    <h1>Olá, {{ auth()->user()->name }}</h1>
    <p class="lead">Acompanhe pedidos, favoritos e avisos do ateliê em um só lugar.</p>
</div>

<div class="account-stats">
    <div class="account-stat">
        <strong>{{ $orders->count() }}{{ $orders->count() >= 4 ? '+' : '' }}</strong>
        <span>Pedidos recentes</span>
    </div>
    <div class="account-stat">
        <strong>{{ $favorites }}</strong>
        <span>Favoritos</span>
    </div>
    <div class="account-stat">
        <strong>{{ $unread }}</strong>
        <span>Avisos não lidos</span>
    </div>
</div>

<div class="account-card">
    <div class="account-card__head">
        <h2>Pedidos recentes</h2>
        <a class="soft" href="{{ route('account.orders') }}">Ver todos</a>
    </div>
    @forelse ($orders as $order)
        <a class="order-row" href="{{ route('account.orders.show', $order) }}">
            <div>
                <div class="order-row__id">{{ $order->number }}</div>
                <div class="order-row__meta">
                    <span>{{ $order->created_at->format('d/m/Y') }}</span>
                    <span>{{ $order->payment_method === 'pix' ? 'Pix' : ($order->payment_method === 'card' ? 'Cartão' : 'Pagamento') }}</span>
                    <span>{{ $order->items_count ?? $order->items()->count() }} {{ ($order->items_count ?? $order->items()->count()) === 1 ? 'item' : 'itens' }}</span>
                </div>
            </div>
            <div class="order-row__side">
                <span class="badge-soft {{ $order->payment_status === 'paid' ? 'is-paid' : 'is-waiting' }}">{{ $order->paymentStatusLabel() }}</span>
                <span class="order-row__total">R$ {{ number_format($order->totalCents() / 100, 2, ',', '.') }}</span>
            </div>
        </a>
    @empty
        <div class="empty-state">
            <p>Você ainda não fez um pedido.</p>
            <p><a href="/produtos/">Ver peças do ateliê</a></p>
        </div>
    @endforelse
</div>
@endsection
