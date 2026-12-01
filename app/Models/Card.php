<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Card extends Model
{
    protected $fillable = ['front_text', 'back_text', 'front_image', 'back_image', 'position'];

    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function deck(): BelongsTo
    {
        return $this->belongsTo(Deck::class);
    }

    public function studyProgress(): HasMany
    {
        return $this->hasMany(StudyProgress::class);
    }
}
