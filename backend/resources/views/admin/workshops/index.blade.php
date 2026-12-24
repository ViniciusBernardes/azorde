@extends('admin.layout')
@section('title', 'Oficinas')
@section('content')
<div class="page-head">
    <div>
        <h1>Oficinas</h1>
        <p class="lead">Divulgação, vagas e inscritos. Ajuste a quantidade de vagas aqui; as inscrições manuais ficam na lista.</p>
    </div>
    <div class="row">
        <a class="btn ghost" href="{{ route('admin.workshops.enrollments') }}">Inscritos</a>
        <a class="btn" href="{{ route('admin.workshops.create') }}">Nova oficina</a>
    </div>
</div>
@if ($errors->any())
    <p class="error">{{ $errors->first() }}</p>
@endif
<div class="table-card">
<table>
    <thead>
        <tr>
            <th></th>
            <th>Oficina</th>
            <th>Agenda</th>
            <th>Valor</th>
            <th>Inscritos / vagas</th>
            <th>Status</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
    @forelse ($workshops as $workshop)
        <tr>
            <td>
                @if ($workshop->cover_image)
                    <img class="thumb" src="{{ $workshop->imageUrl() }}" alt="">
                @endif
            </td>
            <td>
                <strong class="table-title">{{ $workshop->title }}</strong>
                <div class="meta">{{ $workshop->subtitle }}</div>
            </td>
            <td><span class="meta">{{ $workshop->schedule_label }}</span></td>
            <td>R$ {{ number_format($workshop->price_cents / 100, 2, ',', '.') }}</td>
            <td>
                <div>{{ $workshop->occupiedCount() }}{{ $workshop->spots ? ' / '.$workshop->spots : '' }}</div>
                <div class="meta">
                    @if ($workshop->spots)
                        {{ $workshop->remainingSpots() }} vaga{{ $workshop->remainingSpots() === 1 ? '' : 's' }} livre{{ $workshop->remainingSpots() === 1 ? '' : 's' }}
                    @else
                        Sem limite de vagas
                    @endif
                </div>
                <form method="post" action="{{ route('admin.workshops.spots', $workshop) }}" class="row" style="margin-top:.55rem">
                    @csrf @method('put')
                    <input type="number" name="spots" min="1" max="100" value="{{ $workshop->spots }}" placeholder="Vagas" aria-label="Quantidade de vagas de {{ $workshop->title }}" style="width:5.5rem;padding:.45rem .55rem">
                    <button class="ghost" type="submit">Salvar vagas</button>
                </form>
            </td>
            <td>@if($workshop->active)<span class="badge">Ativa</span>@else<span class="badge badge--off">Oculta</span>@endif</td>
            <td class="row">
                <a class="link" href="{{ route('admin.workshops.enrollments', ['workshop_id' => $workshop->id]) }}">Inscritos</a>
                <a class="link" href="{{ route('admin.workshops.edit', $workshop) }}">Editar</a>
                <form method="post" action="{{ route('admin.workshops.destroy', $workshop) }}" onsubmit="return confirm('Remover esta oficina?')">
                    @csrf @method('delete')
                    <button class="ghost" type="submit">Remover</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="7">Nenhuma oficina cadastrada.</td></tr>
    @endforelse
    </tbody>
</table>
</div>
@endsection
