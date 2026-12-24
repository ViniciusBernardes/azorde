<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Workshop;
use App\Models\WorkshopEnrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorkshopController extends Controller
{
    public function index()
    {
        return view('admin.workshops.index', [
            'workshops' => Workshop::query()
                ->withCount([
                    'enrollments',
                    'enrollments as occupied_count' => fn ($query) => $query->occupying(),
                ])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(),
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

    public function updateSpots(Request $request, Workshop $workshop)
    {
        $data = $request->validate([
            'spots' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $workshop->update([
            'spots' => $request->filled('spots') ? (int) $data['spots'] : null,
        ]);

        return back()->with('status', 'Vagas de '.$workshop->title.' atualizadas.');
    }

    public function enrollments(Request $request)
    {
        $query = WorkshopEnrollment::query()->with('workshop')->latest();
        if ($request->filled('workshop_id')) {
            $query->where('workshop_id', (int) $request->input('workshop_id'));
        }

        return view('admin.workshops.enrollments', [
            'enrollments' => $query->get(),
            'workshops' => Workshop::query()
                ->withCount(['enrollments as occupied_count' => fn ($occupied) => $occupied->occupying()])
                ->orderBy('title')
                ->get(),
            'filterWorkshopId' => $request->input('workshop_id'),
        ]);
    }

    public function storeEnrollment(Request $request)
    {
        $data = $request->validate([
            'workshop_id' => ['required', 'exists:workshops,id'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'phone' => ['required', 'string', 'max:40'],
            'cpf' => ['nullable', 'string', 'max:14'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'paid' => ['nullable', 'boolean'],
        ]);

        $cpf = preg_replace('/\D+/', '', (string) ($data['cpf'] ?? '')) ?: null;
        if ($cpf !== null && strlen($cpf) !== 11) {
            return back()->withErrors(['cpf' => 'Informe um CPF válido com 11 dígitos.'])->withInput();
        }

        $paid = $request->boolean('paid');

        $enrollment = DB::transaction(function () use ($data, $cpf, $paid) {
            $workshop = Workshop::query()->whereKey($data['workshop_id'])->lockForUpdate()->firstOrFail();
            if (! $workshop->hasOpenSpot()) {
                return null;
            }

            $enrollment = WorkshopEnrollment::query()->create([
                'workshop_id' => $workshop->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'cpf' => $cpf,
                'notes' => $data['notes'] ?? null,
                'status' => $paid ? 'confirmada' : 'aguardando_pagamento',
                'payment_method' => 'manual',
                'payment_status' => $paid ? 'paid' : 'waiting',
                'amount_cents' => $workshop->price_cents,
                'paid_at' => $paid ? now() : null,
            ]);

            $enrollment->forceFill([
                'reference' => 'OF-'.str_pad((string) $enrollment->id, 5, '0', STR_PAD_LEFT),
            ])->save();

            return $enrollment;
        });

        if (! $enrollment) {
            return back()->withErrors(['workshop_id' => 'Esta oficina não tem vaga disponível. Aumente as vagas ou remova um inscrito.'])->withInput();
        }

        return redirect()
            ->route('admin.workshops.enrollments', ['workshop_id' => $enrollment->workshop_id])
            ->with('status', 'Inscrição manual registrada. A vaga foi ocupada.');
    }

    public function destroyEnrollment(WorkshopEnrollment $enrollment)
    {
        $workshopId = $enrollment->workshop_id;
        $name = $enrollment->name;
        $enrollment->delete();

        return redirect()
            ->route('admin.workshops.enrollments', array_filter(['workshop_id' => $workshopId]))
            ->with('status', $name.' foi removido e a vaga ficou livre.');
    }

    public function updateEnrollment(Request $request, WorkshopEnrollment $enrollment)
    {
        $data = $request->validate([
            'status' => ['required', 'in:nova,aguardando_pagamento,contatada,confirmada,cancelada'],
        ]);

        $reactivating = $enrollment->status === 'cancelada' && $data['status'] !== 'cancelada';
        if ($reactivating) {
            $blocked = DB::transaction(function () use ($enrollment) {
                $workshop = Workshop::query()->whereKey($enrollment->workshop_id)->lockForUpdate()->first();
                return $workshop && ! $workshop->hasOpenSpot();
            });
            if ($blocked) {
                return back()->withErrors(['status' => 'Não há vaga livre para reativar esta inscrição.']);
            }
        }

        $enrollment->update($data);
        if ($data['status'] === 'confirmada' && $enrollment->payment_status !== 'paid') {
            $enrollment->forceFill([
                'payment_status' => 'paid',
                'paid_at' => $enrollment->paid_at ?: now(),
            ])->save();
        }

        $message = $data['status'] === 'cancelada'
            ? 'Inscrição cancelada e vaga liberada.'
            : 'Inscrição atualizada.';

        return back()->with('status', $message);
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
