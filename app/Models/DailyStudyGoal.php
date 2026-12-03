<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
Use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyStudyGoal extends Model
{
    protected $guarded = ['*'];

    protected function casts():array {
        return [
            'study_date' => 'immutable_date', //Xử lý ngày học
            'target_new_cards' => 'integer',    // Tính số thẻ mới
            'target_review_cards' => 'integer', //Tính số thẻ ôn
            'completed_at' => 'immutable_datetime', //Xử lý thời điểm hoàn thành
        ];
    }

    public function user(): BelongsTo {
        return $this->BelongsTo(user::class);
    }

    public function dailyCardReviews(): HasMany {
        return $this->hasMany(DailyCardReview::class);
    }
}
