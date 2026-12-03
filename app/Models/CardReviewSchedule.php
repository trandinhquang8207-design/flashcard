<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CardReviewSchedule extends Model
{
    protected $guarded = ['*'];

    protected function casts():array {
        return [
            'next_review_date' => 'immutable_date',
            'last_review_date' => 'immutable_date',
        ];
    }

    public function user():BelongsTo {
        return $this->belongsTo(User::class);
    }

    public function card(): BelongsTo {
        return $this->belongsTo(Card::class);
    }

    
}
