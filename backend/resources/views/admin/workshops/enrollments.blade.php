@extends('admin.layout')
@section('title', 'Inscritos nas oficinas')
@section('content')
<div class="page-head">
    <div>
        <h1>Inscritos</h1>
        <p class="lead">Inscreva alguém no ateliê, ajuste o status ou remova o inscrito para liberar a vaga.</p>
    </div>
    <a class="btn ghost" href="{{ route('admin.workshops.index') }}">Oficinas</a>
</div>

@if ($errors->any())
    <p class="error">{{ $errors->first() }}</p>
@endif

<form class="card" method="post" action="{{ route('admin.workshops.enrollments.store') }}">
    @csrf
    <h2>Inscrever manualmente</h2>
    <p class="hint">Use para quem combinou a vaga pelo WhatsApp ou pagou fora do site. A inscrição ocupa uma vaga.</p>
    <div class="field-grid field-grid--2">
        <div>
            <label for="workshop_id_manual">Oficina</label>
            <select id="workshop_id_manual" name="workshop_id" required style="width:100%;padding:.7rem .8rem;border:1px solid var(--line);border-radius:8px;font:inherit">
                <option value="">Escolha a oficina</option>
                @foreach ($workshops as $workshop)
                    <option value="{{ $workshop->id }}" @selected((string) old('workshop_id', $filterWorkshopId) === (string) $workshop->id)>
                        {{ $workshop->title }}
                        ({{ $workshop->occupiedCount() }}{{ $workshop->spots ? '/'.$workshop->spots : '' }})
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="name">Nome completo</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required>
        </div>
        <div>
            <label for="phone">WhatsApp</label>
            <input id="phone" name="phone" type="text" value="{{ old('phone') }}" required>
        </div>
        <div>
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required>
        </div>
        <div>
            <label for="cpf">CPF opcional</label>
            <input id="cpf" name="cpf" type="text" value="{{ old('cpf') }}" placeholder="000.000.000-00">
        </div>
        <div>
            <label for="notes">Observação opcional</label>
            <input id="notes" name="notes" type="text" value="{{ old('notes') }}">
        </div>
    </div>
    <label class="check"><input type="checkbox" name="paid" value="1" @checked(old('paid', true))> Já pago / vaga confirmada</label>
    <div class="form-actions" style="position:static;margin-top:1rem">
        <button type="submit">Inscrever</button>
    </div>
</form>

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
                <span class="meta">{{ $enrollment->payment_method === 'card' ? 'Cartão' : ($enrollment->payment_method === 'pix' ? 'Pix' : ($enrollment->payment_method === 'manual' ? 'Manual' : '—')) }}</span><br>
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
                @if ($enrollment->occupiesSpot())
                    <div class="meta">Ocupa vaga</div>
                @else
                    <div class="meta">Vaga livre</div>
                @endif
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
                <form method="post" action="{{ route('admin.workshops.enrollments.destroy', $enrollment) }}" onsubmit="return confirm('Remover {{ $enrollment->name }} e liberar a vaga?')" style="margin-top:.45rem">
                    @csrf @method('delete')
                    <button class="ghost" type="submit">Remover e liberar vaga</button>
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
