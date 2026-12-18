<?php

    return [
        'home' => [
            'label' => 'Trang chủ',
            'icon' => 'bi-house-door-fill',
            'route' => 'home',
            'active' => ['home'],
            'guest' => true,
        ],

        'roadmap' => [
            'label' => 'Lộ trình IT',
            'icon' => 'bi-diagram-3',
            'route' => 'roadmap.index',
            'active' => ['roadmap.index'],
            'guest' => true,
            'description' => 'Học theo lộ trình',
        ],
        'flashcards' => [
            'label' => 'Flashcard',
            'icon' => 'bi-collection',
            'route' => 'decks.index',
            'search_enabled' => false,
            'active' => ['decks.*', 'study.show'],
            'guest' => true,
            'description' => 'Học thẻ ghi nhớ',
        ],
        'review' => [
            'label' => 'Ôn tập',
            'icon' => 'bi-arrow-repeat',
            'route' => 'review.index',
            'active' => ['review.index'],
            'guest' => false,
            'description' => 'Củng cố kiến thức',
        ],
        'history' => [
            'label' => 'Lịch sử học tập',
            'icon' => 'bi-bar-chart',
            'route' => 'study.history.page',
            'active' => ['study.history.page'],
            'guest' => false,
            'description' => 'Theo dõi tiến độ',
        ],
    ];
