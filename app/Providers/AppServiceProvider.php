<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

use App\Services\StreakService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    
    public function boot(): void
    {
        Gate::define('learn', function(User $user):bool {
            return $user->role === 'user';
        });

        Gate::define('admin', function(User $user):bool {
            return $user->role === 'admin';
        });

        View::composer(
            'partials.topbar',
            function(\Illuminate\View\View $view) {
                
                // Lấy tài khoản đang đăng nhập
                $user = request()->user();

                // Guest và Admin không có streak học tập.
                if(!$user?->can('learn')) {
                    $view->with('topbarStreak', null);

                    return;
                }

                // Lấy dữ liệu đã được controller cung cấp.
                $data = $view->getData();

                // Ưu tiên dùng lại kết quả Streak
                // Từ trang chủ và lịch sử học tập.
                $streak = $data['pageStreak']
                    ?? $data['dashboard']['streak']
                    ??  app(StreakService::class)
                        ->getForUser($user, CarbonImmutable::now('UTC'));

                // Truyền tham số ngày học liên tiếp sang topbar
                $view->with(
                    'topbarStreak',
                    $streak['current_streak']
                );
            }
        );
    }
}
