<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Card extends Model
{
    protected $fillable = ['front_text', 'back_text', 'front_image', 'back_image', 'position'];

    /**
     * Xác định đường dẫn hình ảnh Flashcard.
     *
     * Ảnh mới được lưu trong database.
     * Ảnh cũ tiếp tục được đọc từ Laravel Storage.
     */
    public static function imageUrl(?string $ref): ?string
    {
        // 1. Kiểm tra ảnh được lưu trong database.
        if (
            preg_match(
                '/^db:([1-9][0-9]*)$/D',
                $ref ?? '',
                $match
            )
        ) {
            return route('card-images.show', [
                'image' => $match[1]
            ]);
        }

        // 2. Hỗ trợ hình ảnh cũ trong Storage.
        if (
            $ref &&
            !str_contains($ref, '..') &&
            preg_match(
                '~\A(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_.-]+\.(png|jpe?g|webp|gif)\z~i',
                $ref
            )
        ) {
            return asset('storage/' . $ref);
        }

        // 3. Không có ảnh hợp lệ.
        return null;
    }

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

    //Truy xuất lịch sử ôn tập nhiệm vụ liên quan đến 1 thẻ
    public function dailyCardReviews(): HasMany {
        return $this->hasMany(DailyCardReview::class);
    }

    //Truy xuất các bản ghi lịch ôn của thẻ đối với những người học khác nhau.
    public function cardReviewSchedules(): HasMany {
        return $this->hasMany(CardReviewSchedule::class);
    }

}
