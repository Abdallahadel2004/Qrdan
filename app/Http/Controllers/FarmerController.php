<?php

namespace App\Http\Controllers;

use App\Models\Farmer;
use App\Models\GrowthStage;
use App\Models\SensorData;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class FarmerController extends Controller
{
    private const NUTRIENT_SCALE = 5;

    /**
     * Farmer login using login_code -> Sanctum bearer token.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'login_code' => 'required|string|max:64',
        ]);

        $farmer = Farmer::where('login_code', $validated['login_code'])->first();

        if (!$farmer) {
            Log::warning('Farmer login failed: invalid login code.');
            return response()->json(['success' => false, 'message' => 'رمز الدخول غير صحيح'], 401);
        }

        $token = $farmer->createToken('auth_token')->plainTextToken;

        Log::info('Farmer login successful', ['farmer_id' => $farmer->id]);

        return response()->json([
            'success' => true,
            'token' => $token,
            'message' => 'تم تسجيل الدخول بنجاح',
        ]);
    }

    /**
     * Update authenticated farmer GPS coordinates.
     */
    public function updateLocation(Request $request)
    {
        $farmer = $request->user();

        if (!$farmer) {
            return response()->json(['success' => false, 'message' => 'غير مصرح بالدخول'], 401);
        }

        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $farmer->update($validated);

        return response()->json(['success' => true, 'message' => 'تم تحديث الموقع بنجاح']);
    }

    /**
     * Retrieve farm sectors with current growth stage and latest sensor reading.
     */
    public function getFarmData(Request $request)
    {
        $farmer = $request->user();

        if (!$farmer) {
            return response()->json(['success' => false, 'message' => 'غير مصرح بالدخول'], 401);
        }

        $sectors = $farmer->sectors()->get();
        $growthStages = GrowthStage::all();
        $result = [];

        foreach ($sectors as $sector) {
            $sensorData = SensorData::where('sector_id', $sector->id)
                ->orderBy('recorded_at', 'desc')
                ->first();

            $growthStage = null;
            if ($sector->planting_date) {
                $daysSincePlanting = max(0, Carbon::parse($sector->planting_date)->diffInDays(now(), false));
                $growthStage = $growthStages->first(
                    fn ($stage) => $stage->start_day <= $daysSincePlanting && $stage->end_day >= $daysSincePlanting
                );
            }

            $result[] = [
                'sector_internal_id' => $sector->internal_id,
                'sector_number' => $sector->sector_number,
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
                'sensor_data' => $sensorData ? [
                    'nitrogen' => $sensorData->nitrogen !== null ? $sensorData->nitrogen * self::NUTRIENT_SCALE : null,
                    'phosphorus' => $sensorData->phosphorus !== null ? $sensorData->phosphorus * self::NUTRIENT_SCALE : null,
                    'potassium' => $sensorData->potassium !== null ? $sensorData->potassium * self::NUTRIENT_SCALE : null,
                    'soil_humidity' => $sensorData->soil_humidity,
                    'temperature' => $sensorData->temperature,
                    'humidity' => $sensorData->humidity,
                    'recorded_at' => $sensorData->recorded_at,
                ] : null,
            ];
        }

        return response()->json($result);
    }

    /**
     * Update authenticated farmer profile.
     */
    public function updateProfile(Request $request)
    {
        $farmer = $request->user();
        if (!$farmer) {
            return response()->json(['success' => false, 'message' => 'غير مصرح بالدخول'], 401);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'phone' => [
                'sometimes',
                'required',
                'string',
                'regex:/^01[0-9]{9}$/',
                Rule::unique('farmers', 'phone')->ignore($farmer->id),
            ],
        ]);

        $farmer->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث الملف الشخصي بنجاح',
        ]);
    }

    /**
     * Get authenticated farmer profile.
     */
    public function getProfile(Request $request)
    {
        $farmer = $request->user();

        if (!$farmer) {
            return response()->json(['success' => false, 'message' => 'غير مصرح بالدخول'], 401);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'name' => $farmer->name,
                'phone' => $farmer->phone,
                'national_id' => $farmer->national_id,
            ],
        ]);
    }

    /**
     * Get non-preventive alert notifications for authenticated farmer.
     */
    public function getNotifications(Request $request)
    {
        $farmer = $request->user();

        if (!$farmer) {
            return response()->json(['success' => false, 'message' => 'غير مصرح بالدخول'], 401);
        }

        $notifications = DB::table('alerts')
            ->where('farmer_id', $farmer->id)
            ->where('message', 'not like', '%من مراحل البرنامج الوقائي%')
            ->select('message', 'alert_time')
            ->orderBy('alert_time', 'desc')
            ->get();

        return response()->json($notifications);
    }

    /**
     * Fetch current weather for authenticated farmer coordinates via OpenWeatherMap.
     */
    public function getWeather(Request $request)
    {
        $farmer = $request->user();

        if (!$farmer || $farmer->latitude === null || $farmer->longitude === null) {
            return response()->json(['success' => false, 'message' => 'لا يوجد موقع للمستخدم'], 400);
        }

        $apiKey = config('services.openweather.api_key');
        if (empty($apiKey)) {
            return response()->json(['success' => false, 'message' => 'خدمة الطقس غير مهيأة'], 503);
        }

        try {
            $response = Http::timeout(10)->get('https://api.openweathermap.org/data/2.5/weather', [
                'lat' => $farmer->latitude,
                'lon' => $farmer->longitude,
                'appid' => $apiKey,
                'units' => 'metric',
                'lang' => 'ar',
            ]);

            if (!$response->successful()) {
                return response()->json(['success' => false, 'message' => 'تعذر جلب بيانات الطقس'], 502);
            }

            return response()->json([
                'success' => true,
                'weather' => $response->json(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Weather API request failed', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'تعذر جلب بيانات الطقس'], 500);
        }
    }

    /**
     * Logout authenticated farmer (revoke current access token).
     */
    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $currentToken = $user->currentAccessToken();
            if ($currentToken) {
                $currentToken->delete();
            } else {
                $user->tokens()->delete();
            }
        }

        return response()->json(['success' => true, 'message' => 'تم تسجيل الخروج بنجاح']);
    }
}
