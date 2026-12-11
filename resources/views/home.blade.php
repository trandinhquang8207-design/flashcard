@extends('layouts.app')
@section('title', 'Trang chủ', 'IT Flashcards')

@section('content')
    <!-- Laravel tự tìm file resource/views/components/welcome-banner.blade.php -->
    <x-welcome-banner
        :viewer-name="$viewerName ?? null"
    /> 
    <x-quick-access />

    @auth
        <x-study-progress 
            :dashboard="$dashboard ?? null" />
    @endauth
@endsection