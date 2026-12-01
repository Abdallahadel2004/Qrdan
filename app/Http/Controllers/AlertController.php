<?php

namespace App\Http\Controllers;

use App\Models\PreventiveAlert;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AlertController extends Controller
{
    /**
     * Retrieve preventive program tasks for all sectors owned by the authenticated farmer.
     */
    public function getPreventiveTasks(Request $request)
    {
        $farmer = $request->user();

        if (!$farmer) {
            return response()->json(['success' => false, 'message' => 'غير مصرح بالدخول'], 401);
        }

        $preventiveTasks = [];
        $sectors = $farmer->sectors()->get();
        $allPreventive = PreventiveAlert::orderBy('day', 'asc')->get();

        foreach ($sectors as $sector) {
            if (!$sector->planting_date) {
                continue;
            }

            $daysSincePlanting = max(0, Carbon::parse($sector->planting_date)->diffInDays(now(), false));

            foreach ($allPreventive as $task) {
                if ($task->day > $daysSincePlanting) {
                    continue;
                }

                $preventiveTasks[] = [
                    'sector_id' => $sector->id,
                    'sector_number' => $sector->sector_number,
                    'days_since_planting' => $daysSincePlanting,
                    'stage' => $task->stage,
                    'day' => $task->day,
                    'message' => $task->message . ' (من البرنامج الوقائي)',
                    'repetition' => $task->repetition,
                    'is_current' => $task->day <= $daysSincePlanting && $task->day > ($daysSincePlanting - 30),
                ];
            }
        }

        return response()->json([
            'success' => true,
            'preventive_tasks' => $preventiveTasks,
            'total_tasks' => count($preventiveTasks),
        ]);
    }
}
