<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('option_choices', function (Blueprint $table) {
            $table->json('feature_vector')->nullable()->after('option_text'); // trait_code => weight
        });
    }

    public function down(): void
    {
        Schema::table('options', function (Blueprint $table) {
            $table->dropColumn('feature_vector');
        });
    }
};
