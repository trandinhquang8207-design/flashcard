@extends('layouts.auth')

@section('title', 'Đăng ký')

@section('content')
    <h1>Đăng ký</h1>
    @if($errors->any())
        @foreach($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    @endif

    <form action="{{ route('register.store') }}" method="POST">
        @csrf

        <label>Họ tên</label>
        <input type="text" name="name" value="{{ old('name') }}" required>

        <label>Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required>

        <label>Mật khẩu</label>
        <input type="password" name="password" required>

        <label>Xác nhận mật khẩu</label>
        <input type="password" name="password_confirmation" required>

        <button type="submit">Đăng ký</button>
    </form>

    <a href="{{ route('login') }}">Đăng nhập</a>

@endsection