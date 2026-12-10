<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE orders
                MODIFY COLUMN order_status ENUM(
                    'pending',
                    'confirmed',
                    'processing',
                    'shipped',
                    'out_for_delivery',
                    'delivered',
                    'returned',
                    'cancelled'
                ) NOT NULL DEFAULT 'pending'
            ");
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::table('orders')
                ->where('order_status', 'returned')
                ->update(['order_status' => 'delivered']);

            DB::statement("
                ALTER TABLE orders
                MODIFY COLUMN order_status ENUM(
                    'pending',
                    'confirmed',
                    'processing',
                    'shipped',
                    'out_for_delivery',
                    'delivered',
                    'cancelled'
                ) NOT NULL DEFAULT 'pending'
            ");
        }
    }
};
