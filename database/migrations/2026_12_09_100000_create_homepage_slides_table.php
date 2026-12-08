<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homepage_slides', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('position')->unique();
            $table->string('caption', 100);
            $table->string('alt_text', 255);
            $table->string('image_path');
            $table->string('credit_name', 120);
            $table->text('credit_url');
            $table->string('license_name', 120);
            $table->text('license_url');
            $table->timestamps();
        });

        $now = now();
        DB::table('homepage_slides')->insert([
            [
                'position' => 1,
                'caption' => 'Pitch and athletics track',
                'alt_text' => 'Football pitch and athletics track at Aliu Mahama Stadium',
                'image_path' => 'stadium-pitch.jpg',
                'credit_name' => 'Togs-sida',
                'credit_url' => 'https://commons.wikimedia.org/wiki/File:ALIU_MAHAMA_SPORT_STADIUM_-_TAMALE..jpg',
                'license_name' => 'CC BY-SA 4.0',
                'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'position' => 2,
                'caption' => 'Stadium exterior',
                'alt_text' => 'Exterior view of Aliu Mahama Sports Stadium',
                'image_path' => 'stadium-exterior.jpg',
                'credit_name' => 'Samaru Samaru',
                'credit_url' => 'https://commons.wikimedia.org/wiki/File:Aliu_Mahama_Sports_Stadium_Tamale.jpg',
                'license_name' => 'CC BY-SA 4.0',
                'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'position' => 3,
                'caption' => 'Main stadium entrance',
                'alt_text' => 'Main entrance of Aliu Mahama Sports Stadium',
                'image_path' => 'stadium-entrance.jpg',
                'credit_name' => 'Abdul Aziz Issah',
                'credit_url' => 'https://commons.wikimedia.org/wiki/File:Aliu_Mahama_Sports_Stadium.jpg',
                'license_name' => 'CC BY-SA 4.0',
                'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_slides');
    }
};
