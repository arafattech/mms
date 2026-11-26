<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
            $table->time('time');
            $table->unsignedTinyInteger('days_mask')->default(127);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('dose_text', 60);
            $table->decimal('insulin_units', 5, 1)->nullable();
            $table->enum('meal_relation', ['any', 'before_meal', 'after_meal'])->default('any');
            $table->boolean('enabled')->default(true);
            $table->timestamps();

            $table->index(['member_id', 'enabled']);
            $table->index('medicine_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
