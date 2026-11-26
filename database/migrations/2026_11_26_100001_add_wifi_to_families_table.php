<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('families', function (Blueprint $table) {
            // The family's home Wi-Fi, set by the company and sent to the family's boxes.
            $table->string('wifi_ssid', 32)->nullable()->after('notes');
            // Encrypted with the app key (see Family::casts), so it is longer than the 63-character password.
            $table->text('wifi_password')->nullable()->after('wifi_ssid');
        });
    }

    public function down(): void
    {
        Schema::table('families', function (Blueprint $table) {
            $table->dropColumn(['wifi_ssid', 'wifi_password']);
        });
    }
};
