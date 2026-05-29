<?php

namespace App\Http\Traits;

use App\Enums\DISK;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Storage;
use Throwable;

trait AccountingMonthHelper
{
    /**
     * Get 最終承認月 (Accounting Month) from a date and cut-off day.
     *
     * @param  CarbonInterface|string  $date
     * @return string YYYY-MM
     */
    public function resolveAccountingMonth($date, int $cutOffDay): string
    {
        if (! $date instanceof CarbonInterface) {
            $date = Carbon::parse($date);
        }

        return $date->day > $cutOffDay
            ? $date->copy()->addMonthNoOverflow()->format('Y-m')
            : $date->format('Y-m');
    }

    /**
     * Get ダッシュボードの締め日 (dashboard cut-off day) from tenant settings.json (1–28).
     * Default 20 if not set.
     */
    public function getDashboardCutOffDay(string $tenantDatabase): int
    {
        $path = $tenantDatabase.'/settings/settings.json';
        try {
            if (! Storage::disk(DISK::SETTING->value)->exists($path)) {
                return 20;
            }
            $json = Storage::disk(DISK::SETTING->value)->get($path);
            $settings = json_decode($json, true);
            $day = isset($settings['dashboard_cut_off_day']) ? (int) $settings['dashboard_cut_off_day'] : 20;

            return $day >= 1 && $day <= 28 ? $day : 20;
        } catch (Throwable $e) {
            return 20;
        }
    }
}
