<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;

class ConfigController extends Controller
{
    public function index(): JsonResponse
    {
        $auth = AppSetting::authSettings();

        return response()->json([
            'data' => [
                'contact' => AppSetting::contactSettings(),
                'payment' => AppSetting::paymentSettings(),
                'min_app_version' => $auth['min_app_version'],
                'latest_app_version' => $auth['latest_app_version'],
                'update_url' => $auth['update_url'],
            ],
        ]);
    }
}
