<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // (اختياري) إزالة المكررات قبل إضافة الفهرس الفريد
        // هذه الأوامر تبقي أقدم سجل وتحذف المكررات الأحدث لكل (student_id, project_id)
        DB::statement('
            DELETE sp1 FROM saved_projects sp1
            INNER JOIN saved_projects sp2
                ON sp1.student_id = sp2.student_id
               AND sp1.project_id = sp2.project_id
               AND sp1.id > sp2.id
        ');

        Schema::table('saved_projects', function (Blueprint $table) {
            $table->unique(['student_id', 'project_id'], 'saved_projects_student_project_unique');
        });
    }

    public function down(): void
    {
        Schema::table('saved_projects', function (Blueprint $table) {
            $table->dropUnique('saved_projects_student_project_unique');
        });
    }
};
