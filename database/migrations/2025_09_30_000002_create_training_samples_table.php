<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_samples', function (Blueprint $table) {
            $table->id();
            $table->string('label');        // trait_code (مثلاً: DATA, ML, FULLSTACK)
            $table->json('feature_vector'); // المتجه على نفس أبعاد الأوزان
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_samples');
    }
};
