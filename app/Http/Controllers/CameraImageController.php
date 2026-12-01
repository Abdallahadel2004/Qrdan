<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\CameraImage;
use App\Models\Sector;
use App\Services\AiVisionService;
use App\Services\WheatDiseaseDiagnosisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CameraImageController extends Controller
{
    public function __construct(
        protected AiVisionService $aiVision,
        protected WheatDiseaseDiagnosisService $diagnosisService,
    ) {
    }

    /**
     * Upload a multipart camera image and diagnose via FastAPI.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'internal_id' => 'required|exists:sectors,internal_id',
            'image' => 'required|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        $sector = Sector::where('internal_id', $data['internal_id'])->firstOrFail();
        $imagePath = $request->file('image')->store('camera_images', 'public');

        $cameraImage = CameraImage::create([
            'sector_id' => $sector->id,
            'image_path' => $imagePath,
            'captured_at' => now(),
        ]);

        try {
            $imageBase64 = base64_encode(Storage::disk('public')->get($imagePath));
            $aiResult = $this->aiVision->analyzeBase64($imageBase64);
        } catch (\RuntimeException $e) {
            Log::error('AI analysis failed for camera upload', ['error' => $e->getMessage()]);
            return response()->json([
                'message' => 'تعذر تحليل الصورة عبر خدمة الذكاء الاصطناعي حالياً.',
                'sector_internal_id' => $sector->internal_id,
            ], 502);
        }

        return $this->handleAiResult($sector, $cameraImage, $imagePath, $aiResult);
    }

    /**
     * Receive a Base64 camera image from an IoT field sensor and diagnose via FastAPI.
     */
    public function storeFromSensor(Request $request)
    {
        $data = $request->validate([
            'internal_id' => 'required|exists:sectors,internal_id',
            'image_base64' => 'required|string',
        ]);

        $sector = Sector::where('internal_id', $data['internal_id'])->firstOrFail();

        $cleanBase64 = preg_replace('#^data:image/\w+;base64,#i', '', $data['image_base64']);
        $imageBytes = base64_decode($cleanBase64, true);

        if ($imageBytes === false || strlen($imageBytes) === 0) {
            return response()->json(['message' => 'صيغة الصورة غير صحيحة.'], 422);
        }

        $imagePath = 'camera_images/sensor_' . Str::uuid() . '.jpg';
        Storage::disk('public')->put($imagePath, $imageBytes);

        $cameraImage = CameraImage::create([
            'sector_id' => $sector->id,
            'image_path' => $imagePath,
            'captured_at' => now(),
        ]);

        try {
            $aiResult = $this->aiVision->analyzeBase64($cleanBase64);
        } catch (\RuntimeException $e) {
            Log::error('AI analysis failed for sensor camera upload', ['error' => $e->getMessage()]);
            return response()->json([
                'message' => 'تعذر تحليل الصورة عبر خدمة الذكاء الاصطناعي حالياً.',
                'sector_internal_id' => $sector->internal_id,
            ], 502);
        }

        return $this->handleAiResult($sector, $cameraImage, $imagePath, $aiResult);
    }

    /**
     * List camera images for a sector (authenticated farmer must own the sector).
     */
    public function getImagesBySector(Request $request, $sector_id)
    {
        $sector = Sector::where('id', $sector_id)
            ->where('farmer_id', $request->user()->id)
            ->firstOrFail();

        $images = CameraImage::where('sector_id', $sector->id)
            ->orderBy('captured_at', 'desc')
            ->get();

        return response()->json($images);
    }

    /**
     * Get the latest camera image URL for a sector owned by the authenticated farmer.
     */
    public function getLatestImage(Request $request, $sectorId)
    {
        $sector = Sector::where('id', $sectorId)
            ->where('farmer_id', $request->user()->id)
            ->firstOrFail();

        $image = CameraImage::where('sector_id', $sector->id)
            ->orderBy('captured_at', 'desc')
            ->first();

        if (!$image) {
            return response()->json(['message' => 'No image found for this sector'], 404);
        }

        return response()->json([
            'sector_id' => $sector->id,
            'image_url' => asset('storage/' . $image->image_path),
            'captured_at' => $image->captured_at,
        ]);
    }

    protected function handleAiResult(Sector $sector, CameraImage $cameraImage, string $imagePath, array $aiResult)
    {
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
            Alert::create([
                'farmer_id' => $sector->farmer_id,
                'sector_id' => $sector->id,
                'message' => 'الصورة سليمة: لا يوجد مرض ظاهر على النبات.',
                'alert_time' => now(),
            ]);

            $aiResult['status'] = 'سليم';
            $aiResult['message'] = 'لا يوجد مرض. القمح سليم.';
            $cameraImage->update(['ai_result' => $aiResult]);

            return response()->json([
                'message' => 'تم حفظ الصورة وتحليلها: لا يوجد مرض.',
                'sector_internal_id' => $sector->internal_id,
            ], 201);
        }

        $diagnosis = $this->diagnosisService->recordAndDiagnose($sector, $diseaseName);

        $aiResult['treatment'] = [
            'disease_name' => $diagnosis['disease_name'] ?? $diseaseName,
            'stage' => $diagnosis['stage'] ?? null,
            'solution' => $diagnosis['solution'] ?? null,
            'plant_age_months' => $diagnosis['plant_age_months'] ?? null,
        ];
        $cameraImage->update(['ai_result' => $aiResult]);

        $responseBody = [
            'message' => $diagnosis['message'],
            'sector_internal_id' => $sector->internal_id,
        ];

        if (isset($diagnosis['solution'])) {
            $responseBody['solution'] = $diagnosis['solution'];
            $responseBody['stage'] = $diagnosis['stage'];
            $responseBody['disease_name'] = $diagnosis['disease_name'];
        } elseif (isset($diagnosis['invalid_column'])) {
            $responseBody['invalid_column'] = $diagnosis['invalid_column'];
        }

        return response()->json($responseBody, $diagnosis['http_status']);
    }
}
