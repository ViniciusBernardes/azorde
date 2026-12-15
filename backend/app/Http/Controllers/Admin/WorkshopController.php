<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Workshop;
use App\Models\WorkshopEnrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WorkshopController extends Controller
{
    public function index()
    {
        return view('admin.workshops.index', [
            'workshops' => Workshop::query()->withCount('enrollments')->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.workshops.form', [
            'workshop' => new Workshop([
                'active' => true,
                'category' => 'Oficina de Cerâmica',
                'instructor' => 'Isabela Malheiros',
                'location' => 'Azorde Estúdio',
                'pix_key' => '(38) 99735-1632',
                'pix_name' => 'Isabela Rodrigues Malheiros',
                'whatsapp' => '5538997351632',
                'sort_order' => 0,
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['title']);
        if ($request->hasFile('cover_image_file')) {
            $data['cover_image'] = $request->file('cover_image_file')->store('workshops', 'public');
        }
        if ($request->hasFile('detail_image_file')) {
            $data['detail_image'] = $request->file('detail_image_file')->store('workshops', 'public');
        }

        Workshop::query()->create($data);

        return redirect()->route('admin.workshops.index')->with('status', 'Oficina criada.');
    }

    public function edit(Workshop $workshop)
    {
        return view('admin.workshops.form', ['workshop' => $workshop]);
    }

    public function update(Request $request, Workshop $workshop)
    {
        $data = $this->validated($request);
        if ($workshop->title !== $data['title']) {
            $data['slug'] = $this->uniqueSlug($data['title'], $workshop->id);
        }
        if ($request->hasFile('cover_image_file')) {
            $data['cover_image'] = $request->file('cover_image_file')->store('workshops', 'public');
        }
        if ($request->hasFile('detail_image_file')) {
            $data['detail_image'] = $request->file('detail_image_file')->store('workshops', 'public');
        }

        $workshop->update($data);

        return redirect()->route('admin.workshops.index')->with('status', 'Oficina atualizada.');
    }

    public function destroy(Workshop $workshop)
    {
        $workshop->delete();

        return redirect()->route('admin.workshops.index')->with('status', 'Oficina removida.');
    }

    public function enrollments(Request $request)
    {
        $query = WorkshopEnrollment::query()->with('workshop')->latest();
        if ($request->filled('workshop_id')) {
            $query->where('workshop_id', (int) $request->input('workshop_id'));
        }

        return view('admin.workshops.enrollments', [
            'enrollments' => $query->get(),
            'workshops' => Workshop::query()->orderBy('title')->get(),
            'filterWorkshopId' => $request->input('workshop_id'),
        ]);
    }

    public function updateEnrollment(Request $request, WorkshopEnrollment $enrollment)
    {
        $data = $request->validate([
            'status' => ['required', 'in:nova,aguardando_pagamento,contatada,confirmada,cancelada'],
        ]);
        $enrollment->update($data);
        if ($data['status'] === 'confirmada' && $enrollment->payment_status !== 'paid') {
            $enrollment->forceFill([
                'payment_status' => 'paid',
                'paid_at' => $enrollment->paid_at ?: now(),
            ])->save();
        }

        return back()->with('status', 'Inscrição atualizada.');
    }

    private function validated(Request $request): array
    {
        $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:120'],
            'subtitle' => ['nullable', 'string', 'max:180'],
            'instructor' => ['nullable', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:500'],
            'schedule_label' => ['nullable', 'string', 'max:180'],
            'sessions_text' => ['nullable', 'string', 'max:2000'],
            'includes_text' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0'],
            'pix_key' => ['nullable', 'string', 'max:80'],
            'pix_name' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'observation' => ['nullable', 'string', 'max:1000'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'cover_image' => ['nullable', 'string', 'max:255'],
            'detail_image' => ['nullable', 'string', 'max:255'],
            'cover_image_file' => ['nullable', 'image', 'max:8192'],
            'detail_image_file' => ['nullable', 'image', 'max:8192'],
            'spots' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        return [
            'title' => $request->string('title')->toString(),
            'category' => $request->string('category')->toString() ?: 'Oficina de Cerâmica',
            'subtitle' => $request->string('subtitle')->toString() ?: null,
            'instructor' => $request->string('instructor')->toString() ?: null,
            'tagline' => $request->string('tagline')->toString() ?: null,
            'schedule_label' => $request->string('schedule_label')->toString() ?: null,
            'sessions' => $this->linesToSessions($request->string('sessions_text')->toString()),
            'includes' => $this->linesToList($request->string('includes_text')->toString()),
            'price_cents' => (int) round(((float) $request->input('price')) * 100),
            'pix_key' => $request->string('pix_key')->toString() ?: null,
            'pix_name' => $request->string('pix_name')->toString() ?: null,
            'location' => $request->string('location')->toString() ?: null,
            'observation' => $request->string('observation')->toString() ?: null,
            'whatsapp' => preg_replace('/\D+/', '', $request->string('whatsapp')->toString()) ?: null,
            'cover_image' => $request->string('cover_image')->toString() ?: null,
            'detail_image' => $request->string('detail_image')->toString() ?: null,
            'spots' => $request->filled('spots') ? (int) $request->input('spots') : null,
            'sort_order' => (int) $request->input('sort_order', 0),
            'active' => $request->boolean('active'),
        ];
    }

    private function linesToList(string $text): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text) ?: [])));
    }

    private function linesToSessions(string $text): array
    {
        $sessions = [];
        foreach ($this->linesToList($text) as $line) {
            if (str_contains($line, '|')) {
                [$date, $label] = array_map('trim', explode('|', $line, 2));
                $sessions[] = ['date' => $date, 'label' => $label];
            } else {
                $sessions[] = ['date' => '', 'label' => $line];
            }
        }

        return $sessions;
    }

    private function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'oficina';
        $slug = $base;
        $i = 2;
        while (Workshop::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }
}
