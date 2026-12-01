<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudyProgress extends Model
{
    protected $fillable = ['card_id', 'status', 'review_count', 'last_reviewed_at'];

    protected $table = 'study_progress';

    protected function casts(): array
    {
        return ['review_count' => 'integer', 'last_reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }
}
