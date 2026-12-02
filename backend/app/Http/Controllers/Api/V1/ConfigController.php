<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;

class ConfigController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => [
                'contact' => AppSetting::contactSettings(),
                'payment' => AppSetting::paymentSettings(),
            ],
        ]);
    }
}
