<?php

namespace App\Http\Controllers;

use App\Models\GrowthStage;
use App\Models\Sector;
use App\Models\SensorData;
use Carbon\Carbon;
use Illuminate\Http\Request;

class SectorReportController extends Controller
{
    private const NUTRIENT_SCALE = 5;

    public function getNutrientsReportForSector(Request $request, $internal_id)
    {
        $farmer = $request->user();

        $sector = Sector::where('internal_id', $internal_id)
            ->where('farmer_id', $farmer->id)
            ->firstOrFail();

        $now = Carbon::now();

        $growthStage = null;
        if ($sector->planting_date) {
            $daysSincePlanting = max(0, Carbon::parse($sector->planting_date)->diffInDays($now, false));
            $growthStage = GrowthStage::where('start_day', '<=', $daysSincePlanting)
                ->where('end_day', '>=', $daysSincePlanting)
                ->first();
        }

        return response()->json([
            'sector_internal_id' => $sector->internal_id,
            'current_stage' => $growthStage?->stage_name,
            'stage_min_max' => $growthStage ? [
                'soil_humidity' => [
                    'min' => $growthStage->min_soil_humidity,
                    'max' => $growthStage->max_soil_humidity,
                ],
                'nitrogen' => [
                    'min' => $growthStage->min_nitrogen * self::NUTRIENT_SCALE,
                    'max' => $growthStage->max_nitrogen * self::NUTRIENT_SCALE,
                ],
                'phosphorus' => [
                    'min' => $growthStage->min_phosphorus * self::NUTRIENT_SCALE,
                    'max' => $growthStage->max_phosphorus * self::NUTRIENT_SCALE,
                ],
                'potassium' => [
                    'min' => $growthStage->min_potassium * self::NUTRIENT_SCALE,
                    'max' => $growthStage->max_potassium * self::NUTRIENT_SCALE,
                ],
            ] : null,
            'weekly' => $this->aggregateAverages($sector->id, $now->copy()->startOfWeek(), $now->copy()->endOfWeek()),
            'monthly' => $this->aggregateAverages($sector->id, $now->copy()->startOfMonth(), $now->copy()->endOfMonth()),
            'yearly' => $this->aggregateAverages($sector->id, $now->copy()->startOfYear(), $now->copy()->endOfYear()),
        ]);
    }

    private function aggregateAverages(string $sectorId, Carbon $start, Carbon $end): array
    {
        $stats = SensorData::where('sector_id', $sectorId)
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('AVG(potassium) as potassium, AVG(phosphorus) as phosphorus, AVG(nitrogen) as nitrogen, AVG(soil_humidity) as soil_humidity, AVG(temperature) as temperature, AVG(humidity) as humidity')
            ->first();

        return [
            'potassium' => $stats?->potassium !== null ? round((float) $stats->potassium * self::NUTRIENT_SCALE, 2) : null,
            'phosphorus' => $stats?->phosphorus !== null ? round((float) $stats->phosphorus * self::NUTRIENT_SCALE, 2) : null,
            'nitrogen' => $stats?->nitrogen !== null ? round((float) $stats->nitrogen * self::NUTRIENT_SCALE, 2) : null,
            'soil_humidity' => $stats?->soil_humidity !== null ? round((float) $stats->soil_humidity, 2) : null,
            'temperature' => $stats?->temperature !== null ? round((float) $stats->temperature, 2) : null,
            'humidity' => $stats?->humidity !== null ? round((float) $stats->humidity, 2) : null,
        ];
    }
}
