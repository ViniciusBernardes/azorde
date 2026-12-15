@extends('admin.layout')
@section('title', 'Inscritos nas oficinas')
@section('content')
<div class="page-head">
    <div>
        <h1>Inscritos</h1>
        <p class="lead">Dados cadastrais enviados pelo formulário do site.</p>
    </div>
    <a class="btn ghost" href="{{ route('admin.workshops.index') }}">Oficinas</a>
</div>

<form class="card" method="get" action="{{ route('admin.workshops.enrollments') }}">
    <label for="workshop_id">Filtrar por oficina</label>
    <div class="row">
        <select id="workshop_id" name="workshop_id" style="min-width:16rem;padding:.7rem .8rem;border:1px solid var(--line);border-radius:8px;font:inherit">
            <option value="">Todas</option>
            @foreach ($workshops as $workshop)
                <option value="{{ $workshop->id }}" @selected((string) $filterWorkshopId === (string) $workshop->id)>{{ $workshop->title }}</option>
            @endforeach
        </select>
        <button type="submit">Filtrar</button>
    </div>
</form>

<div class="table-card">
<table>
    <thead>
        <tr>
            <th>Quando</th>
            <th>Nome</th>
            <th>Contato</th>
            <th>Oficina</th>
            <th>Pagamento</th>
            <th>Status</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    @forelse ($enrollments as $enrollment)
        <tr>
            <td class="meta">{{ $enrollment->created_at?->format('d/m/Y H:i') }}</td>
            <td>
                <strong class="table-title">{{ $enrollment->name }}</strong>
                @if ($enrollment->cpf)<div class="meta">CPF {{ $enrollment->cpf }}</div>@endif
                @if ($enrollment->notes)<div class="meta">{{ $enrollment->notes }}</div>@endif
            </td>
            <td>
                <div>{{ $enrollment->phone }}</div>
                <div class="meta">{{ $enrollment->email }}</div>
            </td>
            <td>{{ $enrollment->workshop?->title }}</td>
            <td>
                <span class="meta">{{ $enrollment->payment_method === 'card' ? 'Cartão' : ($enrollment->payment_method === 'pix' ? 'Pix' : '—') }}</span><br>
                <span class="badge {{ $enrollment->payment_status === 'paid' ? '' : 'badge--star' }}">{{ $enrollment->paymentStatusLabel() }}</span>
                @if ($enrollment->reference)<div class="meta">{{ $enrollment->reference }}</div>@endif
            </td>
            <td>
                @php
                    $badge = match ($enrollment->status) {
                        'confirmada' => 'badge',
                        'contatada' => 'badge badge--star',
                        'aguardando_pagamento' => 'badge badge--star',
                        'cancelada' => 'badge badge--off',
                        default => 'badge badge--star',
                    };
                @endphp
                <span class="{{ $badge }}">{{ $enrollment->status }}</span>
            </td>
            <td>
                <form method="post" action="{{ route('admin.workshops.enrollments.update', $enrollment) }}" class="row">
                    @csrf @method('put')
                    <select name="status" style="padding:.45rem .55rem;border:1px solid var(--line);border-radius:8px;font:inherit">
                        @foreach (['nova','aguardando_pagamento','contatada','confirmada','cancelada'] as $status)
                            <option value="{{ $status }}" @selected($enrollment->status === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                    <button class="ghost" type="submit">Salvar</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="7">Nenhuma inscrição ainda.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
