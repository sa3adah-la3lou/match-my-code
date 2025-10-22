<?php

namespace App\Services\Analytics;

use App\Models\OpenAIRequestLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OpenAIRequestAnalytics
{
    /**
     * يعيد مصفوفة ['labels'=>[Y-m-d...], 'counts'=>[0,1,2...]]
     * تمثل عدد مرات التوليد لكل يوم خلال آخر $days يوم.
     *
     * المبدأ: نعدّ كل سطر في الجدول باعتباره محاولة توليد (نجاح/فشل).
     * إذا بدك تعتمد "النجاح فقط"، فعّلي شرط الحالة في المكان المعلّق أدناه.
     */
    public function dailyGenerationCounts(int $days = 14, string $tz = 'Asia/Dubai'): array
    {
        $to   = Carbon::now($tz)->endOfDay();
        $from = (clone $to)->subDays($days - 1)->startOfDay();

        // نجمع حسب اليوم
        // ملاحظة: DATE(created_at) كافية لمعظم إعدادات MySQL. لو سجّلت UTC وبدك تحويل TZ داخل SQL، استبدلي بـ CONVERT_TZ.
        $rows = OpenAIRequestLog::query()
            ->whereBetween('created_at', [$from->clone()->utc(), $to->clone()->utc()])
            // ->whereIn('status', ['success', 'ok', '200']) // ← إن أردتِ عدّ النجاحات فقط
            ->selectRaw('DATE(created_at) as day, COUNT(*) as c')
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('c', 'day')
            ->toArray();

        // نبني labels كاملة للأيام المطلوبة ونملأ الفجوات بأصفار
        $labels = [];
        $counts = [];
        for ($d = 0; $d < $days; $d++) {
            $date = $from->clone()->addDays($d)->format('Y-m-d');
            $labels[] = $date;
            $counts[] = (int) ($rows[$date] ?? 0);
        }

        return compact('labels', 'counts');
    }

    /**
     * (اختياري) توزيع آخر 24 ساعة بالساعة.
     * يعيد ['labels'=>['00','01',...,'23'], 'counts'=>[0..]].
     */
    public function hourlyLast24h(string $tz = 'Asia/Dubai'): array
    {
        $to   = Carbon::now($tz);
        $from = (clone $to)->subDay();

        $rows = OpenAIRequestLog::query()
            ->whereBetween('created_at', [$from->clone()->utc(), $to->clone()->utc()])
            ->selectRaw('HOUR(created_at) as h, COUNT(*) as c')
            ->groupBy('h')
            ->pluck('c', 'h')
            ->toArray();

        $labels = [];
        $counts = [];
        for ($h = 0; $h < 24; $h++) {
            $labels[] = str_pad((string)$h, 2, '0', STR_PAD_LEFT);
            $counts[] = (int) ($rows[$h] ?? 0);
        }

        return compact('labels', 'counts');
    }
}
