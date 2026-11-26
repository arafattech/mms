<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('name');
            $table->string('strength', 60)->nullable();
            $table->enum('kind', ['oral', 'insulin'])->default('oral');
            $table->enum('insulin_type', ['rapid', 'short', 'intermediate', 'long', 'mixed'])->nullable();
            $table->unsignedTinyInteger('slot')->nullable();
            $table->text('instructions')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['member_id', 'active', 'slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicines');
    }
};
