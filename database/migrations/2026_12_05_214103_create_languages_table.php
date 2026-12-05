<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('languages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 15)->unique();
            $table->string('name', 100);
            $table->string('native_name', 100)->nullable();
            $table->string('flag', 20)->nullable();
            $table->string('flag_img', 50)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('languages')->insert([
            ['code' => 'en', 'name' => 'English',  'native_name' => 'English',  'flag' => '🇺🇸', 'flag_img' => 'gb.png', 'is_default' => true,  'is_active' => true, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'fr', 'name' => 'French',   'native_name' => 'Français', 'flag' => '🇫🇷', 'flag_img' => 'fr.png', 'is_default' => false, 'is_active' => true, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'de', 'name' => 'German',   'native_name' => 'Deutsch',  'flag' => '🇩🇪', 'flag_img' => 'de.png', 'is_default' => false, 'is_active' => true, 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'es', 'name' => 'Spanish',  'native_name' => 'Español',  'flag' => '🇪🇸', 'flag_img' => 'es.png', 'is_default' => false, 'is_active' => true, 'sort_order' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'it', 'name' => 'Italian',  'native_name' => 'Italiano', 'flag' => '🇮🇹', 'flag_img' => 'it.png', 'is_default' => false, 'is_active' => true, 'sort_order' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'zh', 'name' => 'Chinese',  'native_name' => '中文',     'flag' => '🇨🇳', 'flag_img' => 'cn.png', 'is_default' => false, 'is_active' => true, 'sort_order' => 6, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('languages');
    }
};
