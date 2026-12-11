<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\StudyController;
use App\Http\Controllers\StudyStatisticsController;

Route::get('/', [HomeController::class, 'index']) ->name('home');
Route::view('/roadmap', 'roadmap.index')->name('roadmap.index');

//Route dành cho người chưa đăng nhập 
Route::middleware('guest')->group(function() {
    Route::get('/login', [
        AuthController::class, 'showLogin'
    ])->name('login');

    //throttle: giới hạn tần suất gửi yêu cầu
    Route::post('/login', [
        AuthController::class, 'login'
    ])->middleware('throttle:5,1')
        ->name('login.store');

    Route::get('/register', [
        AuthController::class, 'showRegister'
    ])->name('register');

    Route::post('/register', [
        AuthController::class, 'register'
    ])->middleware('throttle:5,1')
        ->name('register.store');
});

//Route yêu cầu đăng nhập
Route::middleware('auth')->group(function () {

    //Đăng xuất
    Route::post('/logout', [
        AuthController::class, 'logout'
    ])->name('logout');

    //Trang học Flashcard
    Route::get('/study/{deck}', [
        StudyController::class, 'show'
    ])->name('study.show');

    //Đánh giá Flashcard
    Route::post('/cards/{card}/progress', [
        StudyController::class, 'evaluate'
    ])->name('study.evaluate');

    //Thống kê lịch sử học tập
    Route::get('/study-progress/history', [
        StudyStatisticsController::class, 'history'
    ])->name('study.history');
});