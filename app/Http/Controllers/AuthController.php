<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse {
        $credentials = $request->safe()->only([
            'email', 'password',
        ]);

        if(!Auth::guard('web')->attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => 'Email hoặc mật khẩu không đúng.',
            ]);
        }

        $request->session()->regenerate();

        return Redirect::intended(route('home'));
    }

    public function showRegister(): View {
        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse {
        try {
            $user = User::create(
                $request->safe()->only([
                    'name',
                    'email',
                    'password',
                ])
            );
        }

        catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'email' => 'Email đã được sử dụng.',
            ]);
        }

        //truy vấn người dùng và kiểm tra mật khẩu đã băm
        Auth::guard('web')->login($user);

        //tạo session ID mới sau khi đăng nhập để chống Session Fixation
        $request->session()->regenerate();

        return Redirect::intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return Redirect::route('home');
    }
}
