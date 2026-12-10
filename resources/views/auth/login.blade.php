@extends('layouts.auth')

@section('title', 'Đăng nhập')

@section('content')
    <h1>Đăng nhập</h1>

    @if($errors->any()) 
        @foreach($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    @endif

    <form action="{{ route('login.store') }}" method="POST">
        @csrf

        <label>Email</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
        <label>Mật khẩu</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
        
        <button type="submit">Đăng nhập</button>
    </form>

    <a href="{{ route('register') }}">Đăng ký</a>


@endsection
