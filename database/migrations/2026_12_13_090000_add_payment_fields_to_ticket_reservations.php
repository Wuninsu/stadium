<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_reservations', function (Blueprint $table) {
            $table->string('payment_reference')->nullable()->unique();
            $table->decimal('payment_amount', 12, 2)->nullable();
            $table->char('payment_currency', 3)->nullable();
            $table->string('payment_status')->default('not_required')->index();
            $table->timestamp('paid_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_reservations', function (Blueprint $table) {
            $table->dropUnique(['payment_reference']);
            $table->dropIndex(['payment_status']);
            $table->dropColumn([
                'payment_reference',
                'payment_amount',
                'payment_currency',
                'payment_status',
                'paid_at',
            ]);
        });
    }
};
