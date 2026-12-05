<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('payment_status', ['pending', 'processing', 'paid', 'failed', 'refunded'])
                ->default('pending')
                ->change();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->enum('status', ['pending', 'processing', 'paid', 'failed', 'refunded'])
                ->default('pending')
                ->change();

            $table->foreignId('collected_by_admin_id')
                ->nullable()
                ->after('paid_at')
                ->constrained('admins')
                ->nullOnDelete();
            $table->timestamp('collected_at')->nullable()->after('collected_by_admin_id');

            $table->string('refund_transaction_id')->nullable()->after('collected_at')->index();
            $table->decimal('refund_amount', 10, 2)->nullable()->after('refund_transaction_id');
            $table->string('refund_reason', 500)->nullable()->after('refund_amount');
            $table->foreignId('refunded_by_admin_id')
                ->nullable()
                ->after('refund_reason')
                ->constrained('admins')
                ->nullOnDelete();
            $table->timestamp('refunded_at')->nullable()->after('refunded_by_admin_id');
            $table->json('gateway_response')->nullable()->after('refunded_at');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('refunded_by_admin_id');
            $table->dropConstrainedForeignId('collected_by_admin_id');
            $table->dropColumn([
                'collected_at',
                'refund_transaction_id',
                'refund_amount',
                'refund_reason',
                'refunded_at',
                'gateway_response',
            ]);
            $table->enum('status', ['pending', 'paid', 'failed', 'refunded'])
                ->default('pending')
                ->change();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])
                ->default('pending')
                ->change();
        });
    }
};
