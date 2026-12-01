<?php

namespace App\Http\Controllers;

use App\Models\Sector;
use App\Services\WheatDiseaseDiagnosisService;
use Illuminate\Http\Request;

class WheatDiseaseController extends Controller
{
    public function __construct(protected WheatDiseaseDiagnosisService $diagnosisService)
    {
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sector_id' => 'required|exists:sectors,id',
            'disease_name' => 'required|string|in:rust,septoria_blotch,powdery_mildew,aphid',
        ]);

        $sector = Sector::findOrFail($validated['sector_id']);
        $diagnosis = $this->diagnosisService->recordAndDiagnose($sector, $validated['disease_name']);

        if ($diagnosis['status'] !== 'solved') {
            return response()->json([
                'message' => $diagnosis['message'],
            ], $diagnosis['http_status']);
        }

        return response()->json([
            'message' => 'تم تخزين بيانات المرض بنجاح',
            'disease' => [
                'name' => $diagnosis['disease_name'],
                'sector_id' => $sector->id,
                'detected_at' => $diagnosis['detected_at'],
                'stage' => $diagnosis['stage'],
                'solution' => $diagnosis['solution'],
            ],
        ], 201);
    }
}
