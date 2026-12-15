<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workshops', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('category')->default('Oficina de Cerâmica');
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('instructor')->nullable();
            $table->text('tagline')->nullable();
            $table->string('schedule_label')->nullable();
            $table->json('sessions')->nullable();
            $table->json('includes')->nullable();
            $table->unsignedInteger('price_cents');
            $table->string('pix_key')->nullable();
            $table->string('pix_name')->nullable();
            $table->string('location')->nullable();
            $table->text('observation')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('detail_image')->nullable();
            $table->unsignedSmallInteger('spots')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('workshop_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workshop_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone');
            $table->string('cpf', 14)->nullable();
            $table->text('notes')->nullable();
            $table->string('status')->default('nova');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workshop_enrollments');
        Schema::dropIfExists('workshops');
    }
};
