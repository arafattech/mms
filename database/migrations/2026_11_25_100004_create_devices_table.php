<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('serial', 40)->unique();
            $table->foreignId('family_id')->nullable()->constrained('families')->nullOnDelete();
            $table->foreignId('member_id')->nullable()->unique()->constrained('members')->nullOnDelete();
            $table->string('name');
            $table->char('token_hash', 64)->unique();
            $table->unsignedTinyInteger('slot_count')->default(4);

            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->integer('last_rssi')->nullable();
            $table->string('fw_version', 32)->nullable();
            $table->string('mac', 32)->nullable();
            $table->decimal('last_temp_c', 5, 2)->nullable();
            $table->boolean('temp_alarm')->default(false);
            $table->boolean('time_valid')->default(false);

            $table->unsignedInteger('schedule_version')->default(1);
            $table->string('pending_command', 32)->nullable();

            $table->smallInteger('tz_offset_min')->default(360);
            $table->unsignedTinyInteger('snooze_minutes')->default(5);
            $table->unsignedSmallInteger('missed_after_minutes')->default(30);
            $table->unsignedSmallInteger('sync_interval_sec')->default(60);
            $table->boolean('buzzer_enabled')->default(true);
            $table->boolean('temp_monitor')->default(true);
            $table->decimal('temp_min', 4, 1)->default(2.0);
            $table->decimal('temp_max', 4, 1)->default(30.0);

            $table->timestamps();

            $table->index('family_id');
            $table->index('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
