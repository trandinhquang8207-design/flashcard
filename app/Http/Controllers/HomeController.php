<?php

namespace App\Http\Controllers;

use App\Services\DailyStudyService;
use App\Services\StreakService;
use App\Services\StudyStatisticsService;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct(
        private DailyStudyService $dailyStudy,
        private StreakService $streak,
        private StudyStatisticsService $statistics
    ) {}

    public function index(Request $request): view {

        $user = $request->user();

        //Nếu chưa đăng nhập
        if($user === null) {
            return view('home', [
                'viewerName' => null,
                'dashboard' => null,
            ]);
        }

        //Xác định thời gian
        $now = CarbonImmutable::now('UTC');

        //Tổng hợp dữ liệu dashboard
        $dashboard = [
            'daily' => $this->dailyStudy->getToday($user, $now),

            'streak' => $this->streak->getForUser($user, $now),

            'overview' => $this->statistics->getForUser($user, $now),

            'history' => $this->statistics->getHistory($user, $now, '7_days'),

            'categories' => $this->statistics->getCategoryProgress($user, $now),
        ];

        return view('home', [
            'viewerName' => $user->name,
            'dashboard' => $dashboard,
        ]);
    }
}
