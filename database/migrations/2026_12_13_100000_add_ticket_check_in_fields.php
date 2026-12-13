<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_reservations', function (Blueprint $table) {
            $table->timestamp('checked_in_at')->nullable()->index();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ticket_reservations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('checked_in_by');
            $table->dropIndex(['checked_in_at']);
            $table->dropColumn('checked_in_at');
        });
    }
};
