<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Deck extends Model
{
    protected $fillable = ['category_id', 'title', 'slug', 'description', 'cover_image', 'visibility', 'status'];

    use SoftDeletes;

    //Kho học chung. SoftDelete tự loại bộ thẻ đã xóa mềm.
    public function scopeStudyable(Builder $query): Builder {
        return $query->where('visibility','public')
            ->where('status','published');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }
}
