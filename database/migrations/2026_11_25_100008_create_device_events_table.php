<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('device_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
            $table->string('uid', 64)->unique();
            $table->enum('type', ['confirmed', 'snoozed', 'missed']);
            // Intentionally no foreign key: the schedule may be deleted while the box still reports it.
            $table->unsignedBigInteger('schedule_id')->nullable();
            $table->dateTime('scheduled_for');
            $table->dateTime('occurred_at');
            $table->timestamps();

            $table->index(['device_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_events');
    }
};
