<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Sector;
use App\Models\WheatDisease;
use App\Models\WheatDiseaseSolution;
use App\Models\WheatDiseaseStage;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class WheatDiseaseDiagnosisService
{
    public const SUPPORTED_DISEASES = [
        'rust',
        'septoria_blotch',
        'powdery_mildew',
        'aphid',
    ];

    /**
     * Record a detected disease for a sector, resolve its growth-based stage & solution,
     * and create the corresponding farmer alert.
     */
    public function recordAndDiagnose(Sector $sector, string $rawDiseaseName): array
    {
        $diseaseName = preg_replace('/[^a-zA-Z0-9_]/', '', strtolower(trim($rawDiseaseName)));
        $detectedAtColumn = $diseaseName . '_detected_at';

        if (!in_array($diseaseName, self::SUPPORTED_DISEASES, true) || !Schema::hasColumn('wheat_diseases', $detectedAtColumn)) {
            Log::warning('Unsupported wheat disease column', [
                'disease_name' => $diseaseName,
                'column' => $detectedAtColumn,
            ]);

            return [
                'status' => 'invalid_disease',
                'http_status' => 400,
                'message' => 'العمود غير موجود في قاعدة البيانات.',
                'invalid_column' => $detectedAtColumn,
            ];
        }

        $disease = WheatDisease::firstOrNew(['sector_id' => $sector->id]);
        $disease->{$detectedAtColumn} = now();
        $disease->{$diseaseName} = true;
        $disease->save();

        if (!$sector->planting_date) {
            Log::error('Planting date missing for sector', ['sector_internal_id' => $sector->internal_id]);

            return [
                'status' => 'missing_planting_date',
                'http_status' => 404,
                'message' => 'لا توجد بيانات زراعة لهذا القطاع.',
            ];
        }

        $plantingDate = Carbon::parse($sector->planting_date);
        $detectionDate = Carbon::parse($disease->{$detectedAtColumn});
        $diffInMonths = round($plantingDate->diffInDays($detectionDate) / 30, 2);

        $stage = WheatDiseaseStage::where('disease_name', $diseaseName)
            ->where('min_months', '<=', $diffInMonths)
            ->where(function ($query) use ($diffInMonths) {
                $query->whereNull('max_months')->orWhere('max_months', '>=', $diffInMonths);
            })
            ->first();

        if (!$stage) {
            Log::warning('No suitable disease stage found', [
                'disease_name' => $diseaseName,
                'diff_in_months' => $diffInMonths,
            ]);

            return [
                'status' => 'no_stage',
                'http_status' => 404,
                'message' => 'لم يتم العثور على مرحلة مناسبة لهذا المرض.',
                'disease_name' => $diseaseName,
                'detected_at' => $disease->{$detectedAtColumn},
                'plant_age_months' => $diffInMonths,
            ];
        }

        $solution = WheatDiseaseSolution::where('disease_name', $diseaseName)
            ->where('stage', $stage->stage)
            ->first();

        if (!$solution) {
            Alert::create([
                'farmer_id' => $sector->farmer_id,
                'sector_id' => $sector->id,
                'message' => 'لا يوجد حل متاح لهذه المرحلة.',
                'alert_time' => now(),
            ]);

            return [
                'status' => 'no_solution',
                'http_status' => 200,
                'message' => 'تم تحديث بيانات المرض ولكن لم يتم العثور على حل.',
                'disease_name' => $diseaseName,
                'stage' => $stage->stage,
                'detected_at' => $disease->{$detectedAtColumn},
                'plant_age_months' => $diffInMonths,
            ];
        }

        Alert::create([
            'farmer_id' => $sector->farmer_id,
            'sector_id' => $sector->id,
            'message' => 'تم العثور على حل: ' . $solution->solution,
            'alert_time' => now(),
        ]);

        return [
            'status' => 'solved',
            'http_status' => 201,
            'message' => 'تم حفظ الصورة وتحليلها بنجاح. تم العثور على حل.',
            'disease_name' => $diseaseName,
            'stage' => $stage->stage,
            'solution' => $solution->solution,
            'detected_at' => $disease->{$detectedAtColumn},
            'plant_age_months' => $diffInMonths,
        ];
    }
}
