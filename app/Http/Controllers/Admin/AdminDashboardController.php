<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\Category;
use App\Models\Deck;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.index', [
            'stats' => [
                'categories' => Category::count(),
                'decks' => Deck::count(),
                'cards' => Card::count(),
            ],
            'recentDecks' => Deck::query()
                ->with('category:id,name')
                ->withCount('cards')
                ->latest()
                ->limit(6)
                ->get(),
        ]);
    }
}
