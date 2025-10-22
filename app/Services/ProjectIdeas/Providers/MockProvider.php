<?php

namespace App\Services\ProjectIdeas\Providers;

use App\Services\ProjectIdeas\Provider;

class MockProvider implements Provider
{
    public function name(): string
    {
        return 'mock';
    }

    public function complete(string $prompt): ?string
    {
        // JSON جاهز ثابت وبسيط
        return json_encode([
            'title' => 'دفتر مهام للطلاب مع تذكيرات',
            'description' => 'تطبيق ويب بسيط لإدارة مهام الدراسة، يتيح إنشاء المهام، تحديد مواعيد، وتذكيرات يومية.',
            'duration_days' => 30,
            'features' => [
                'إضافة/تعديل/حذف مهمة',
                'تحديد موعد وتذكير يومي',
                'تصنيفات وأوسمة',
                'بحث وتصفيات',
                'تقرير أسبوعي مختصر',
            ],
            'tech_stack' => ['Laravel', 'MySQL', 'Bootstrap'],
            'difficulty' => 2,
            'rationale' => 'يوزّع العمل بين التحليل والتنفيذ والتنظيم والتعاون بشكل متوازن.',
        ], JSON_UNESCAPED_UNICODE);
    }
}
