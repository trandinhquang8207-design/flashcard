<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request): view {
        return view('home', [
            'viewerName' => $request->user()?->name,
        ]);
    }
}
