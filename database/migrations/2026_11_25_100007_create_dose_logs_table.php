<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('dose_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->dateTime('scheduled_for');
            $table->enum('status', ['pending', 'confirmed', 'snoozed', 'missed'])->default('pending');
            $table->unsignedTinyInteger('snooze_count')->default(0);
            $table->dateTime('confirmed_at')->nullable();
            $table->timestamps();

            $table->unique(['schedule_id', 'scheduled_for']);
            $table->index(['member_id', 'scheduled_for']);
            $table->index(['status', 'scheduled_for']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dose_logs');
    }
};
