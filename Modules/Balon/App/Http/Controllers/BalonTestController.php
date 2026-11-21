<?php

namespace Modules\Balon\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Balon\App\Services\BalonServices;

class BalonTestController extends Controller
{
    protected $balonService;

    public function __construct(BalonServices $balonService)
    {
        $this->balonService = $balonService;
    }

    /**
     * شبیه‌سازی callback برای تست
     */
    public function simulateCallback(Request $request)
    {
        // نمونه داده‌های callback
        $callbackData = [
            'uuid' => $request->input('uuid', 'test-uuid-' . time()),
            'state' => $request->input('state', 'loan_filled')
        ];

        // اضافه کردن فیلدهای اختیاری بر اساس state
        switch ($callbackData['state']) {
            case 'blocked':
                $callbackData['reason'] = $request->input('reason', 'دلیل مسدود شدن وام');
                break;
            
            case 'user_need_correction':
                $callbackData['need_to_correct_fields'] = $request->input('fields', ['amount', 'loan_due']);
                break;
        }

        // ارسال به سرویس callback
        $result = $this->balonService->handleCallback($callbackData);

        return response()->json([
            'status' => 'success',
            'message' => 'Callback simulated successfully',
            'callback_data' => $callbackData,
            'result' => $result
        ]);
    }
} 