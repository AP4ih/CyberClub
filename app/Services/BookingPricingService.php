<?php

namespace App\Services;

use Carbon\Carbon;

class BookingPricingService
{
    public function quote(float $hourlyRate, Carbon $start, int $billableMinutes, ?array $promo = null): array
    {
        $basePrice = round($hourlyRate * $billableMinutes / 60, 2);
        $dayMinutes = $this->daytimeMinutes($start, $billableMinutes);
        $dayDiscount = round($hourlyRate * $dayMinutes / 60 * 0.20, 2);
        $priceAfterDayDiscount = max(0, $basePrice - $dayDiscount);
        $promoDiscount = $promo && $promo['type'] === 'percent'
            ? round($priceAfterDayDiscount * ((int) $promo['value']) / 100, 2)
            : 0;

        return [
            'base_price' => $basePrice,
            'day_discount_amount' => $dayDiscount,
            'discount_amount' => $promoDiscount,
            'total_price' => max(0, round($priceAfterDayDiscount - $promoDiscount, 2)),
        ];
    }

    private function daytimeMinutes(Carbon $start, int $minutes): int
    {
        $end = $start->copy()->addMinutes($minutes);
        $day = $start->copy()->startOfDay();
        $total = 0;

        while ($day->lt($end)) {
            $dayStart = $day->copy()->setTime(6, 0);
            $dayEnd = $day->copy()->setTime(19, 0);
            $overlapStart = $start->gt($dayStart) ? $start : $dayStart;
            $overlapEnd = $end->lt($dayEnd) ? $end : $dayEnd;

            if ($overlapEnd->gt($overlapStart)) {
                $total += $overlapStart->diffInMinutes($overlapEnd);
            }

            $day->addDay();
        }

        return $total;
    }
}
