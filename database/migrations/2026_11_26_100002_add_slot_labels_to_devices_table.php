<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            // Names of the compartments ("Morning", "Noon", "Night"), a JSON list. Null = the default names.
            $table->json('slot_labels')->nullable()->after('slot_count');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn('slot_labels');
        });
    }
};
