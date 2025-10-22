<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // 1) فكّ القيود أولاً
        Schema::table('suggestion_requests', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropForeign(['test_id']);
        });

        // 2) تعديل الأعمدة لتصبح NULL (MySQL/MariaDB)
        DB::statement('ALTER TABLE suggestion_requests MODIFY COLUMN student_id BIGINT UNSIGNED NULL;');
        DB::statement('ALTER TABLE suggestion_requests MODIFY COLUMN test_id   BIGINT UNSIGNED NULL;');

        // 3) إعادة القيود
        Schema::table('suggestion_requests', function (Blueprint $table) {
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('test_id')->references('id')->on('personality_tests')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::table('suggestion_requests', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropForeign(['test_id']);
        });

        DB::statement('ALTER TABLE suggestion_requests MODIFY COLUMN student_id BIGINT UNSIGNED NOT NULL;');
        DB::statement('ALTER TABLE suggestion_requests MODIFY COLUMN test_id   BIGINT UNSIGNED NOT NULL;');

        Schema::table('suggestion_requests', function (Blueprint $table) {
            $table->foreign('student_id')->references('id')->on('students')->onDelete('cascade');
            $table->foreign('test_id')->references('id')->on('personality_tests')->onDelete('cascade');
        });
    }
};
