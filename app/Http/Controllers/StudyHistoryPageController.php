<?php

namespace App\Http\Controllers;

use App\Services\StreakService;
use App\Services\StudyStatisticsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StudyHistoryPageController extends Controller
{
    public function __construct(
        private StudyStatisticsService $statistics,
        private StreakService $streak
    ) {}    

    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        abort_if($user === null, 401);
        $now = CarbonImmutable::now('UTC');

        return response()->view('study.history', [
            'overview' => $this->statistics
                ->getForUser($user, $now),

            'pageStreak' =>$this->streak
                ->getForUser($user, $now),

            'history' =>$this->statistics
                ->getHistory($user, $now, '7_days'),
            
            'categories' =>$this->statistics
                ->getCategoryProgress($user, $now),
        ])->header('Cache-Control', 'private, no-store');
    }
}
