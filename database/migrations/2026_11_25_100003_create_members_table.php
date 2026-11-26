<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained('families')->cascadeOnDelete();
            $table->string('name');
            $table->string('relation', 40)->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->enum('type', ['general', 'diabetic'])->default('general');
            $table->enum('diabetes_type', ['type1', 'type2', 'gestational', 'other'])->nullable();
            $table->integer('glucose_low')->default(70);
            $table->integer('glucose_high')->default(180);
            $table->string('color', 9)->default('#006699');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['family_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
