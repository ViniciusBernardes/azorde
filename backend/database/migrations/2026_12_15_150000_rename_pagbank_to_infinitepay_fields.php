<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['orders', 'workshop_enrollments'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (! Schema::hasColumn($tableName, 'infinitepay_slug')) {
                    $table->string('infinitepay_slug')->nullable()->after('payment_status');
                }
                if (! Schema::hasColumn($tableName, 'infinitepay_transaction_nsu')) {
                    $table->string('infinitepay_transaction_nsu')->nullable()->after('infinitepay_slug');
                }
                if (! Schema::hasColumn($tableName, 'payment_url')) {
                    $table->text('payment_url')->nullable();
                }
            });

            if (Schema::hasColumn($tableName, 'pagbank_checkout_id')) {
                DB::table($tableName)->orderBy('id')->chunkById(100, function ($rows) use ($tableName) {
                    foreach ($rows as $row) {
                        DB::table($tableName)->where('id', $row->id)->update([
                            'infinitepay_slug' => $row->pagbank_checkout_id,
                            'infinitepay_transaction_nsu' => $row->pagbank_order_id,
                        ]);
                    }
                });

                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn(['pagbank_checkout_id', 'pagbank_order_id']);
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['orders', 'workshop_enrollments'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (! Schema::hasColumn($tableName, 'pagbank_checkout_id')) {
                    $table->string('pagbank_checkout_id')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'pagbank_order_id')) {
                    $table->string('pagbank_order_id')->nullable();
                }
            });

            if (Schema::hasColumn($tableName, 'infinitepay_slug')) {
                DB::table($tableName)->orderBy('id')->chunkById(100, function ($rows) use ($tableName) {
                    foreach ($rows as $row) {
                        DB::table($tableName)->where('id', $row->id)->update([
                            'pagbank_checkout_id' => $row->infinitepay_slug,
                            'pagbank_order_id' => $row->infinitepay_transaction_nsu,
                        ]);
                    }
                });

                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn(['infinitepay_slug', 'infinitepay_transaction_nsu', 'payment_url']);
                });
            }
        }
    }
};
