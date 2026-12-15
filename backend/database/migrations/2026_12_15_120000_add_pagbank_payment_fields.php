<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method')->nullable()->after('phone');
            $table->string('payment_status')->default('pending')->after('payment_method');
            $table->string('pagbank_checkout_id')->nullable()->after('payment_status');
            $table->string('pagbank_order_id')->nullable()->after('pagbank_checkout_id');
            $table->text('pix_qr_text')->nullable()->after('pagbank_order_id');
            $table->text('pix_qr_image')->nullable()->after('pix_qr_text');
            $table->unsignedInteger('discount_cents')->default(0)->after('shipping_cents');
            $table->timestamp('paid_at')->nullable()->after('pix_qr_image');
        });

        Schema::table('workshop_enrollments', function (Blueprint $table) {
            $table->string('payment_method')->nullable()->after('notes');
            $table->string('payment_status')->default('pending')->after('payment_method');
            $table->string('pagbank_checkout_id')->nullable()->after('payment_status');
            $table->string('pagbank_order_id')->nullable()->after('pagbank_checkout_id');
            $table->text('pix_qr_text')->nullable()->after('pagbank_order_id');
            $table->text('pix_qr_image')->nullable()->after('pix_qr_text');
            $table->string('reference')->nullable()->unique()->after('pix_qr_image');
            $table->unsignedInteger('amount_cents')->nullable()->after('reference');
            $table->timestamp('paid_at')->nullable()->after('amount_cents');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'payment_method',
                'payment_status',
                'pagbank_checkout_id',
                'pagbank_order_id',
                'pix_qr_text',
                'pix_qr_image',
                'discount_cents',
                'paid_at',
            ]);
        });

        Schema::table('workshop_enrollments', function (Blueprint $table) {
            $table->dropColumn([
                'payment_method',
                'payment_status',
                'pagbank_checkout_id',
                'pagbank_order_id',
                'pix_qr_text',
                'pix_qr_image',
                'reference',
                'amount_cents',
                'paid_at',
            ]);
        });
    }
};
