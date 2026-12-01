<?php

namespace App\Http\Controllers;

use App\Models\Farmer;
use App\Services\InfobipService;
use Illuminate\Http\Request;

class FarmerAuthController extends Controller
{
    public function __construct(protected InfobipService $infobipService)
    {
    }

    public function retrieveLoginCode(Request $request)
    {
        $request->validate([
            'phone' => 'required|string|regex:/^01[0-9]{9}$/',
            'national_id' => 'required|digits:14',
            'name' => 'required|string|max:255',
        ]);

        $farmer = Farmer::where('phone', $request->phone)
            ->where('national_id', $request->national_id)
            ->where('name', $request->name)
            ->first();

        if (!$farmer) {
            return response()->json(['message' => 'بيانات غير صحيحة، تأكد من المدخلات'], 404);
        }

        $phoneWithCountryCode = '20' . ltrim($farmer->phone, '0');

        if ($this->infobipService->sendWhatsAppLoginCode($phoneWithCountryCode, $farmer->login_code)) {
            return response()->json(['message' => 'تم إرسال كود الدخول عبر واتساب']);
        }

        return response()->json(['message' => 'فشل في إرسال الرسالة، حاول لاحقًا'], 500);
    }
}
