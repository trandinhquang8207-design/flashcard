<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use App\Http\Requests\StudyHistoryRequest;
use Carbon\CarbonImmutable;
use App\Services\StudyStatisticsService;

class StudyStatisticsController extends Controller
{
    public function __construct(
        private StudyStatisticsService $statistics
    ) {}

    public function history(StudyHistoryRequest $request): JsonResponse {
        //Xác định dữ liệu đầu vào
        $data = $request->validated();

        $user = $request->user();

        $now = CarbonImmutable::now('UTC');

        //Xử lý bộ lọc
        $period = $data['period'] ?? '7_days';

        $from = $period === 'custom'
            ? $data['from']
            : null;

        $to = $period === 'custom'
            ? $data['to']
            : null;
        //gọi StudyStatisticsService
        $history = $this->statistics->getHistory(
            $user,
            $now,
            $period,
            $from,
            $to
        );

        //Trả về Json Response
        return response()->json([
            'data' => $history,
        ])->header('Cache-Control', 'private, no-store');
        //Header (cache-control) hạn chế việc lưu cache HTTP đối với dữ liệu thống kê cá nhân.
    }
}
