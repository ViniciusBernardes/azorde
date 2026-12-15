@extends('admin.layout')
@section('title', 'Oficinas')
@section('content')
<div class="page-head">
    <div>
        <h1>Oficinas</h1>
        <p class="lead">Divulgação e vagas. As inscrições chegam na lista de inscritos.</p>
    </div>
    <div class="row">
        <a class="btn ghost" href="{{ route('admin.workshops.enrollments') }}">Inscritos</a>
        <a class="btn" href="{{ route('admin.workshops.create') }}">Nova oficina</a>
    </div>
</div>
<div class="table-card">
<table>
    <thead>
        <tr>
            <th></th>
            <th>Oficina</th>
            <th>Agenda</th>
            <th>Valor</th>
            <th>Inscritos</th>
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
            <td>{{ $workshop->enrollments_count }}</td>
            <td>@if($workshop->active)<span class="badge">Ativa</span>@else<span class="badge badge--off">Oculta</span>@endif</td>
            <td class="row">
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
