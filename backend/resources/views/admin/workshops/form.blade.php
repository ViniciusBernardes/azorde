@extends('admin.layout')
@section('title', $workshop->exists ? 'Editar oficina' : 'Nova oficina')
@section('content')
@php
    $sessionsText = collect($workshop->sessions ?? [])->map(function ($s) {
        $date = $s['date'] ?? '';
        $label = $s['label'] ?? '';
        return trim($date) !== '' ? $date.' | '.$label : $label;
    })->implode("\n");
    $includesText = implode("\n", $workshop->includes ?? []);
@endphp
<div class="page-head">
    <div>
        <h1>{{ $workshop->exists ? 'Editar oficina' : 'Nova oficina' }}</h1>
        <p class="lead">Textos e imagens que aparecem na página pública de inscrição.</p>
    </div>
</div>

<form method="post" enctype="multipart/form-data" action="{{ $workshop->exists ? route('admin.workshops.update', $workshop) : route('admin.workshops.store') }}">
    @csrf
    @if ($workshop->exists) @method('put') @endif

    <section class="card">
        <h2>Divulgação</h2>
        <label for="category">Categoria</label>
        <input id="category" name="category" type="text" value="{{ old('category', $workshop->category) }}">
        <label for="title">Título</label>
        <input id="title" name="title" type="text" value="{{ old('title', $workshop->title) }}" required>
        <label for="subtitle">Subtítulo</label>
        <input id="subtitle" name="subtitle" type="text" value="{{ old('subtitle', $workshop->subtitle) }}" placeholder="modelagem e esmaltação">
        <label for="instructor">Instrutora</label>
        <input id="instructor" name="instructor" type="text" value="{{ old('instructor', $workshop->instructor) }}">
        <label for="tagline">Chamada</label>
        <textarea id="tagline" name="tagline">{{ old('tagline', $workshop->tagline) }}</textarea>
    </section>

    <section class="card">
        <h2>Agenda e valor</h2>
        <label for="schedule_label">Resumo da agenda</label>
        <input id="schedule_label" name="schedule_label" type="text" value="{{ old('schedule_label', $workshop->schedule_label) }}" placeholder="Quartas-feiras, das 18h às 21h">
        <label for="sessions_text">Encontros (um por linha: data | descrição)</label>
        <textarea id="sessions_text" name="sessions_text" placeholder="06/01 | 1º encontro — modelagem">{{ old('sessions_text', $sessionsText) }}</textarea>
        <div class="field-grid field-grid--2">
            <div>
                <label for="price">Investimento (R$)</label>
                <input id="price" name="price" type="number" min="0" step="0.01" value="{{ old('price', $workshop->exists ? number_format($workshop->price_cents / 100, 2, '.', '') : '') }}" required>
            </div>
            <div>
                <label for="spots">Vagas</label>
                <input id="spots" name="spots" type="number" min="1" value="{{ old('spots', $workshop->spots) }}">
            </div>
        </div>
        <label for="includes_text">Incluso (um item por linha)</label>
        <textarea id="includes_text" name="includes_text">{{ old('includes_text', $includesText) }}</textarea>
        <label for="observation">Observação</label>
        <textarea id="observation" name="observation">{{ old('observation', $workshop->observation) }}</textarea>
    </section>

    <section class="card">
        <h2>Pagamento e contato</h2>
        <div class="field-grid field-grid--2">
            <div>
                <label for="pix_key">Chave Pix</label>
                <input id="pix_key" name="pix_key" type="text" value="{{ old('pix_key', $workshop->pix_key) }}">
            </div>
            <div>
                <label for="pix_name">Nome Pix</label>
                <input id="pix_name" name="pix_name" type="text" value="{{ old('pix_name', $workshop->pix_name) }}">
            </div>
        </div>
        <div class="field-grid field-grid--2">
            <div>
                <label for="location">Local</label>
                <input id="location" name="location" type="text" value="{{ old('location', $workshop->location) }}">
            </div>
            <div>
                <label for="whatsapp">WhatsApp (só números)</label>
                <input id="whatsapp" name="whatsapp" type="text" value="{{ old('whatsapp', $workshop->whatsapp) }}">
            </div>
        </div>
    </section>

    <section class="card">
        <h2>Imagens</h2>
        <p class="hint">Pode colar o caminho (ex.: /assets/oficinas/kit-cafe-capa.jpg) ou enviar um arquivo.</p>
        <label for="cover_image">Capa (URL ou caminho)</label>
        <input id="cover_image" name="cover_image" type="text" value="{{ old('cover_image', $workshop->cover_image) }}">
        <label for="cover_image_file">Ou enviar capa</label>
        <input id="cover_image_file" name="cover_image_file" type="file" accept="image/*">
        @if ($workshop->cover_image)
            <img class="thumb thumb--lg" src="{{ $workshop->imageUrl() }}" alt="">
        @endif
        <label for="detail_image">Arte detalhe (URL ou caminho)</label>
        <input id="detail_image" name="detail_image" type="text" value="{{ old('detail_image', $workshop->detail_image) }}">
        <label for="detail_image_file">Ou enviar detalhe</label>
        <input id="detail_image_file" name="detail_image_file" type="file" accept="image/*">
    </section>

    <section class="card">
        <h2>Publicação</h2>
        <div class="field-grid field-grid--2">
            <div>
                <label for="sort_order">Ordem</label>
                <input id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $workshop->sort_order ?? 0) }}">
            </div>
        </div>
        <label class="check"><input type="checkbox" name="active" value="1" @checked(old('active', $workshop->active ?? true))> Visível no site</label>
    </section>

    <div class="form-actions">
        <button type="submit">Salvar oficina</button>
        <a class="btn ghost" href="{{ route('admin.workshops.index') }}">Voltar</a>
    </div>
</form>
@endsection
