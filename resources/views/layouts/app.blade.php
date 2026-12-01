@extends('welcome')

@section('body-class', 'app-layout')

@section('body')
    <div class="app-wrapper">
        @include('partials.sidebar')
        <div class='app-content'>
            @include('partials.topbar')
            <main id="main-content" class="app-main">
                @yield('content')
            </main>
        </div>
    </div>
@endsection