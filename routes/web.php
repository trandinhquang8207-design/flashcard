<?php

use Illuminate\Support\Facades\Route;

// Controller dành cho người dùng.
use App\Http\Controllers\HomeController;
use App\Http\Controllers\DeckController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StudyController;
use App\Http\Controllers\StudyStatisticsController;
use App\Http\Controllers\StudyHistoryPageController;
use App\Http\Controllers\ReviewController;

// Controller dành cho quản trị viên.
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminDeckController;
use App\Http\Controllers\Admin\AdminCardController;

// 1. Trang chủ dùng chung.
Route::get('/', [HomeController::class, 'index'])
    ->name('home');


// 2. Chức năng dành cho Guest.
Route::middleware('guest')->group(function () {

    // Hiển thị trang đăng nhập.
    Route::get('/login', [
        AuthController::class, 'showLogin'
    ])->name('login');

    // Xử lý đăng nhập.
    Route::post('/login', [
        AuthController::class, 'login'
    ])->middleware('throttle:5,1')
        ->name('login.store');

    // Hiển thị trang đăng ký.
    Route::get('/register', [
        AuthController::class, 'showRegister'
    ])->name('register');

    // Xử lý đăng ký.
    Route::post('/register', [
        AuthController::class, 'register'
    ])->middleware('throttle:5,1')
        ->name('register.store');
});


// 3. Chức năng yêu cầu đăng nhập.
Route::middleware('auth')->group(function () {

    // 3.1. Đăng xuất dành cho cả User và Admin.
    Route::post('/logout', [
        AuthController::class, 'logout'
    ])->name('logout');


    // 3.2. Nhóm chức năng học tập dành riêng cho User.
    Route::middleware('can:learn')->group(function () {

        // Trang Gợi ý.
        Route::view('/roadmap', 'roadmap.index')
            ->name('roadmap.index');

        // Trang Ôn tập lấy dữ liệu từ database.
        Route::get('/review', [
            ReviewController::class,
            'index'
        ])->name('review.index');


        // Bắt đầu hoặc tiếp tục ôn tập.
        Route::get('/review/study', [
            ReviewController::class,
            'study'
        ])->name('review.study');

        //Kho Flashcard 
        Route::get('/decks', [DeckController::class, 'index'])
            ->name('decks.index');

        // Trang chi tiết bộ thẻ dành cho User.
        Route::get('/decks/{deck}', [DeckController::class, 'show'])
            ->whereNumber('deck')
            ->name('decks.show');   

        // Tiếp tục học các thẻ mới.
        Route::get('/study/new', [
            StudyController::class,
            'fresh'
        ])->name('study.new');


        // Trang học Flashcard theo bộ thẻ.
        Route::get('/study/{deck}', [
            StudyController::class,
            'show'
        ])
            ->whereNumber('deck')
            ->name('study.show');

        // Ghi nhận kết quả đánh giá Flashcard.
        Route::post('/cards/{card}/progress', [
            StudyController::class, 'evaluate'
        ])->name('study.evaluate');

        // API thống kê lịch sử học tập.
        Route::get('/study-progress/history', [
            StudyStatisticsController::class, 'history'
        ])->name('study.history');

        // Trang Lịch sử học tập.
        Route::get(
            '/learning-history',
            StudyHistoryPageController::class
        )->name('study.history.page');
    });

    // 3.3. Nhóm chức năng quản trị dành riêng cho Admin.
    Route::middleware('can:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function () {
            Route::get('/', AdminDashboardController::class)->name('dashboard');
            Route::resource('categories', AdminCategoryController::class)->except(['show']);
            Route::resource('decks', AdminDeckController::class)->except(['show']);
            Route::resource('cards', AdminCardController::class)->except(['show']);
    });

    // R1-10: Hiển thị ảnh Flashcard từ database.
    // Sử dụng chung cho Admin và User đã đăng nhập.
    Route::get(
        '/card-images/{image}',
        \App\Http\Controllers\CardImageController::class
    )
        ->middleware('auth')
        ->whereNumber('image')
        ->name('card-images.show');    
});


