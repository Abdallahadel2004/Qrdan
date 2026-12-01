<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\CameraImage;
use App\Models\GrowthStage;
use App\Models\PreventiveAlert;
use App\Models\Sector;
use App\Models\SensorData;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SensorDataController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'sectors' => 'required|array|min:1',
            'sectors.*.internal_id' => 'required|exists:sectors,internal_id',
            'sectors.*.temperature' => 'nullable|numeric',
            'sectors.*.humidity' => 'nullable|numeric',
            'sectors.*.soil_humidity' => 'nullable|numeric',
            'sectors.*.nitrogen' => 'nullable|numeric',
            'sectors.*.phosphorus' => 'nullable|numeric',
            'sectors.*.potassium' => 'nullable|numeric',
            'sectors.*.image' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
        ], [
            'sectors.required' => 'يجب إرسال بيانات القطاعات.',
            'sectors.*.internal_id.required' => 'معرف القطاع مطلوب.',
            'sectors.*.internal_id.exists' => 'القطاع غير موجود.',
            'sectors.*.image.image' => 'يجب أن تكون الصورة من نوع jpeg أو png أو jpg.',
            'sectors.*.image.max' => 'يجب ألا تتجاوز الصورة 5 ميجابايت.',
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['sectors'] as $sectorData) {
                $sector = Sector::where('internal_id', $sectorData['internal_id'])->firstOrFail();

                $sensorData = SensorData::create([
                    'sector_id' => $sector->id,
                    'farmer_id' => $sector->farmer_id,
                    'temperature' => $sectorData['temperature'] ?? null,
                    'humidity' => $sectorData['humidity'] ?? null,
                    'soil_humidity' => $sectorData['soil_humidity'] ?? null,
                    'nitrogen' => $sectorData['nitrogen'] ?? null,
                    'phosphorus' => $sectorData['phosphorus'] ?? null,
                    'potassium' => $sectorData['potassium'] ?? null,
                    'recorded_at' => now(),
                ]);

                if (isset($sectorData['image']) && $sectorData['image']->isValid()) {
                    $imagePath = $sectorData['image']->store('camera_images', 'public');

                    CameraImage::create([
                        'sector_id' => $sector->id,
                        'image_path' => $imagePath,
                        'captured_at' => now(),
                    ]);
                }

                if (!$sector->planting_date) {
                    Log::warning('Planting date not set for sector', ['sector_id' => $sector->id]);
                    continue;
                }

                $alerts = [];
                $plantingDate = Carbon::parse($sector->planting_date);
                $currentDate = Carbon::parse($sensorData->recorded_at);
                $daysSincePlanting = max(0, $plantingDate->diffInDays($currentDate, false));

                $growthStage = GrowthStage::where('start_day', '<=', $daysSincePlanting)
                    ->where('end_day', '>=', $daysSincePlanting)
                    ->first();

                if ($growthStage) {
                    $this->checkGrowthStageConditions($sensorData, $growthStage, $alerts);
                }

                $this->checkEnvironmentalDiseaseRisks($sensorData, $alerts);
                $this->checkPreventiveProgram($sector, $daysSincePlanting, $alerts);

                foreach ($alerts as $alertMessage) {
                    Alert::create([
                        'farmer_id' => $sector->farmer_id,
                        'sector_id' => $sector->id,
                        'message' => $alertMessage,
                        'alert_time' => now(),
                    ]);
                }
            }
        });

        return response()->json([
            'message' => 'تم حفظ البيانات والصور والتنبيهات بنجاح',
        ], 201);
    }

    private function checkGrowthStageConditions(SensorData $sensorData, GrowthStage $growthStage, array &$alerts): void
    {
        $fieldsAr = [
            'nitrogen' => 'النيتروجين',
            'phosphorus' => 'الفوسفور',
            'potassium' => 'البوتاسيوم',
            'soil_humidity' => 'رطوبة التربة',
        ];

        $conditions = [
            'soil_humidity' => ['min_soil_humidity', 'max_soil_humidity'],
            'nitrogen' => ['min_nitrogen', 'max_nitrogen'],
            'phosphorus' => ['min_phosphorus', 'max_phosphorus'],
            'potassium' => ['min_potassium', 'max_potassium'],
        ];

        foreach ($conditions as $field => [$minField, $maxField]) {
            if ($sensorData->{$field} === null) {
                continue;
            }

            $minValue = $growthStage->{$minField};
            $maxValue = $growthStage->{$maxField};

            if ($field === 'soil_humidity') {
                if ($minValue !== null && $sensorData->{$field} < $minValue) {
                    $alerts[] = 'رطوبة التربة منخفضة، الأرض محتاجة ري.';
                } elseif ($maxValue !== null && $sensorData->{$field} > $maxValue) {
                    $alerts[] = 'رطوبة التربة مرتفعة، الأرض مش محتاجة ري.';
                }
                continue;
            }

            $fieldAr = $fieldsAr[$field] ?? $field;
            if ($minValue !== null && $sensorData->{$field} < $minValue) {
                $alerts[] = "مستوى {$fieldAr} أقل من المطلوب لهذه المرحلة.";
            } elseif ($maxValue !== null && $sensorData->{$field} > $maxValue) {
                $alerts[] = "مستوى {$fieldAr} أعلى من المطلوب لهذه المرحلة.";
            }
        }
    }

    private function checkEnvironmentalDiseaseRisks(SensorData $sensorData, array &$alerts): void
    {
        if ($sensorData->temperature !== null && $sensorData->soil_humidity !== null) {
            if ($sensorData->temperature >= 10 && $sensorData->temperature <= 25 && $sensorData->soil_humidity > 60) {
                $alerts[] = 'احتمالية إصابة القمح بالصدأ (Rust) بسبب الحرارة ورطوبة التربة العالية.';
            }
            if ($sensorData->temperature >= 15 && $sensorData->temperature <= 20 && $sensorData->soil_humidity > 70) {
                $alerts[] = 'احتمالية إصابة القمح بالتبقع السبتوري (Septoria Leaf Blotch) بسبب رطوبة التربة المرتفعة.';
            }
            if ($sensorData->temperature >= 15 && $sensorData->temperature <= 22 && $sensorData->soil_humidity >= 50 && $sensorData->soil_humidity <= 70) {
                $alerts[] = 'احتمالية إصابة القمح بالبياض الدقيقي (Powdery Mildew) بسبب رطوبة التربة المتوسطة.';
            }
        }

        if ($sensorData->temperature !== null && $sensorData->nitrogen !== null) {
            if ($sensorData->temperature >= 15 && $sensorData->temperature <= 25 && $sensorData->nitrogen > 100) {
                $alerts[] = 'احتمالية انتشار حشرة المن (Aphids) بسبب التسميد النيتروجيني العالي.';
            }
        }
    }

    private function checkPreventiveProgram(Sector $sector, int $daysSincePlanting, array &$alerts): void
    {
        $preventiveAlerts = PreventiveAlert::where('day', '<=', $daysSincePlanting)->get();
        if ($preventiveAlerts->isEmpty()) {
            return;
        }

        $existingMessages = Alert::where('sector_id', $sector->id)
            ->where('message', 'like', '%مراحل البرنامج الوقائي%')
            ->pluck('message');

        foreach ($preventiveAlerts as $preventive) {
            $alreadySent = $existingMessages->contains(
                fn ($existing) => str_contains($existing, $preventive->message)
            );

            if (!$alreadySent) {
                $alerts[] = "تنبيه وقائي: {$preventive->message} (من مراحل البرنامج الوقائي)";
            }
        }
    }
}
