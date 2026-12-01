<?php

namespace App\Http\Controllers;

use App\Models\CameraImageforphone;
use App\Models\Sector;
use App\Services\AiVisionService;
use App\Services\WheatDiseaseDiagnosisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PhoneCameraImageController extends Controller
{
    public function __construct(
        protected AiVisionService $aiVision,
        protected WheatDiseaseDiagnosisService $diagnosisService,
    ) {
    }

    public function store(Request $request)
    {
        $request->validate([
            'sector_internal_id' => 'required|exists:sectors,internal_id',
            'image' => 'required|string|max:2048000',
        ]);

        $farmer = $request->user();
        $sector = Sector::where('internal_id', $request->sector_internal_id)
            ->where('farmer_id', $farmer->id)
            ->first();

        if (!$sector) {
            return response()->json(['message' => 'القطاع غير موجود أو غير مصرح بالوصول إليه'], 404);
        }

        if (CameraImageforphone::hasReachedDailyLimit($sector->id)) {
            return response()->json([
                'message' => 'تم الوصول للحد الأقصى للصور اليومية لهذا القطاع',
                'daily_limit' => CameraImageforphone::DAILY_IMAGE_LIMIT,
                'images_today' => CameraImageforphone::getDailyImageCount($sector->id),
            ], 429);
        }

        $fileName = null;
        $cameraImage = null;

        try {
            $cleanBase64 = preg_replace('#^data:image/\w+;base64,#i', '', $request->image);
            $imageData = base64_decode($cleanBase64, true);

            if ($imageData === false || strlen($imageData) === 0) {
                return response()->json(['message' => 'صيغة الصورة غير صحيحة'], 422);
            }

            $fileName = Str::uuid() . '.jpg';
            $imagePath = 'phone_camera_images/' . $fileName;
            Storage::disk('public')->put($imagePath, $imageData);

            $cameraImage = CameraImageforphone::create([
                'sector_id' => $sector->id,
                'image_path' => $imagePath,
                'captured_at' => now(),
            ]);

            $aiResult = $this->aiVision->analyzeBase64($cleanBase64);
            $diseaseName = $aiResult['disease_name'] ?? null;

            if ($diseaseName === 'unknown') {
                Storage::disk('public')->delete($imagePath);
                $cameraImage->delete();

                return response()->json([
                    'message' => 'الصورة مش واضحة صورها مرة تانية',
                    'sector_internal_id' => $sector->internal_id,
                ], 200);
            }

            if (empty($diseaseName) || $diseaseName === 'healthy_wheat') {
                $aiResult['status'] = 'سليم';
                $aiResult['message'] = 'لا يوجد مرض. القمح سليم.';
                $cameraImage->update(['ai_result' => $aiResult]);

                $imagesToday = CameraImageforphone::getDailyImageCount($sector->id);

                return response()->json([
                    'message' => 'تم استلام الصورة وتحليلها: القمح سليم.',
                    'sector_internal_id' => $sector->internal_id,
                    'images_today' => $imagesToday,
                    'remaining_today' => CameraImageforphone::DAILY_IMAGE_LIMIT - $imagesToday,
                ], 200);
            }

            $diagnosis = $this->diagnosisService->recordAndDiagnose($sector, $diseaseName);

            $aiResult['treatment'] = [
                'disease_name' => $diagnosis['disease_name'] ?? $diseaseName,
                'stage' => $diagnosis['stage'] ?? null,
                'solution' => $diagnosis['solution'] ?? null,
                'detection_date' => now()->format('Y-m-d H:i:s'),
                'plant_age_months' => $diagnosis['plant_age_months'] ?? null,
            ];
            $cameraImage->update(['ai_result' => $aiResult]);

            $imagesToday = CameraImageforphone::getDailyImageCount($sector->id);

            $responseBody = [
                'message' => $diagnosis['message'],
                'sector_internal_id' => $sector->internal_id,
                'images_today' => $imagesToday,
                'remaining_today' => CameraImageforphone::DAILY_IMAGE_LIMIT - $imagesToday,
            ];

            if (isset($diagnosis['solution'])) {
                $responseBody['solution'] = $diagnosis['solution'];
                $responseBody['stage'] = $diagnosis['stage'];
                $responseBody['disease_name'] = $diagnosis['disease_name'];
            } elseif (isset($diagnosis['invalid_column'])) {
                $responseBody['invalid_column'] = $diagnosis['invalid_column'];
            }

            return response()->json($responseBody, $diagnosis['http_status']);
        } catch (\RuntimeException $e) {
            if ($fileName) {
                Storage::disk('public')->delete('phone_camera_images/' . $fileName);
            }
            $cameraImage?->delete();

            Log::error('AI service failed during phone image upload', ['error' => $e->getMessage()]);

            return response()->json([
                'message' => 'تعذر تحليل الصورة عبر خدمة الذكاء الاصطناعي حالياً.',
            ], 502);
        } catch (\Throwable $e) {
            if ($fileName) {
                Storage::disk('public')->delete('phone_camera_images/' . $fileName);
            }
            $cameraImage?->delete();

            Log::error('Error processing phone camera image', ['error' => $e->getMessage()]);

            return response()->json([
                'message' => 'حدث خطأ أثناء معالجة الصورة',
            ], 500);
        }
    }

    public function getBySector(Request $request, $sectorId)
    {
        $sector = Sector::where('id', $sectorId)
            ->where('farmer_id', $request->user()->id)
            ->firstOrFail();

        $images = CameraImageforphone::where('sector_id', $sector->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($images);
    }
}
