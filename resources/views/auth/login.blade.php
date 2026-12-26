@extends('layouts.auth')
@section('title', 'Đăng nhập')
@section('content')
<h1 id="heading">Đăng nhập</h1>
<form action="{{ route('login.store') }}" method="POST">
    @csrf
    <label for="email">Email</label>
    <div class="field">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18v14H3zM3 6l9 7 9-7"/></svg>
        <input id="email" name="email" type="email" autocomplete="email"
               placeholder="ban@example.com" value="{{ old('email') }}" maxlength="255"  required
               @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
    </div>
    @error('email')
        <p class="error" role="alert" id="email-error">{{ $message }}</p>
    @enderror
    <label for="password">Mật khẩu</label>
    <div class="field">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 10h14v11H5zM8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg>
        <input id="password" name="password" type="password" autocomplete="current-password"
               placeholder="Nhập mật khẩu" maxlength="255" required
               @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
        <button type="button" class="eye" aria-label="Hiện mật khẩu" aria-controls="password" aria-pressed="false">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12Q12-4 22 12Q12 28 2 12Z"/><circle cx="12" cy="12" r="3"/><line x1="3" y1="3" x2="21" y2="21"/></svg>
        </button>
    </div>
    @error('password')
        <p class="error" role="alert" id="password-error">{{ $message }}</p>
    @enderror
    <button class="submit" type="submit">Đăng nhập <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7"/></svg></button>
</form>
<p class="switch">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký</a></p>
@endsection