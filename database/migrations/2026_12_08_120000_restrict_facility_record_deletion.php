<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['bookings', 'events', 'facility_maintenance_logs'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['facility_id']);
                $table->foreign('facility_id')
                    ->references('id')
                    ->on('facilities')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['bookings', 'events', 'facility_maintenance_logs'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['facility_id']);
                $table->foreign('facility_id')
                    ->references('id')
                    ->on('facilities')
                    ->cascadeOnDelete();
            });
        }
    }
};
