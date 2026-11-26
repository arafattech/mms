<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['super_admin', 'family_owner', 'family_user'])
                ->default('family_user')
                ->after('password');
            $table->foreignId('family_id')
                ->nullable()
                ->after('role')
                ->constrained('families')
                ->cascadeOnDelete();
            $table->boolean('active')->default(true)->after('family_id');
            $table->boolean('must_change_password')->default(false)->after('active');

            $table->index(['family_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['family_id', 'role']);
            $table->dropConstrainedForeignId('family_id');
            $table->dropColumn(['role', 'active', 'must_change_password']);
        });
    }
};
