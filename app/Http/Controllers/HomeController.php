<?php

namespace App\Http\Controllers;

use App\Services\DailyStudyService;
use App\Services\StreakService;
use App\Services\StudyStatisticsService;

use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class HomeController extends Controller
{
    public function __construct(
        private DailyStudyService $dailyStudy,
        private StreakService $streak,
        private StudyStatisticsService $statistics
    ) {}

    public function index(Request $request): View|RedirectResponse {

        $user = $request->user();

        //Nếu chưa đăng nhập
        if($user === null) {
            return view('home', [
                'viewerName' => null,
                'dashboard' => null,
            ]);
        }

        //Admin thì sử dụng giao diện riêng
        if($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        //Kiểm tra quyền truy cập Trang chủ học tập.
        Gate::authorize('learn');

        //Xác định thời gian
        $now = CarbonImmutable::now('UTC');

        //Tổng hợp dữ liệu dashboard
        $dashboard = [
            'daily' => $this->dailyStudy->getToday($user, $now),

            'streak' => $this->streak->getForUser($user, $now),

            'overview' => $this->statistics->getForUser($user, $now),
        ];

        //Truyền dữ liệu sang trang chủ user.
        return view('home', [
            'viewerName' => $user->name,
            'dashboard' => $dashboard,
        ]);
    }
}
