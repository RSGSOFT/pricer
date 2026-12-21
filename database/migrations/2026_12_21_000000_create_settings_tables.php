<?php

use App\Services\Frontol\SettingsStore;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSettingsTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('name')->primary();
            $table->text('value');
        });

        Schema::create('scale_prefixes', function (Blueprint $table) {
            $table->string('prefix', 2)->primary();
            $table->string('name');
        });

        SettingsStore::importOldFiles();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('scale_prefixes');
        Schema::dropIfExists('settings');
    }
}
