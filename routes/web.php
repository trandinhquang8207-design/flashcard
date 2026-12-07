<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;

Route::get('/', [HomeController::class, 'index']) ->name('home');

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
    Route::post('/logout', [
        AuthController::class, 'logout'
    ])->name('logout');
});