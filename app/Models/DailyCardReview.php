<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class DailyCardReview extends Model
{
    protected $guarded = ['*'];

    protected function casts():array {
        return [
            'first_reviewed_at' => 'immutable_datetime', //first_reviewed_at: được chuyển thành đối tượng ngày giờ bất biến, thuận tiện cho việc xử lý thời điểm học tập.
        ];
    }

    public function dailyStudyGoal():BelongsTo {
        return $this->belongsTo(DailyStudyGoal::class);
    }

    public function card(): BelongsTo {
        return $this->belongsTo(Card::class);
    }

    protected static function booted(): void {                  //booted: phương thức được gọi khi mô hình được khởi tạo, cho phép bạn đăng ký các sự kiện hoặc thực hiện các thao tác khác liên quan đến mô hình.
        static::creating(function(DailyCardReview $review) {    //creating: sự kiện được kích hoạt trước khi một bản ghi mới được tạo trong cơ sở dữ liệu. Nó cho phép bạn thực hiện các kiểm tra hoặc thao tác trước khi dữ liệu được lưu.
            if($review->card_id === null) {                     //review: Đối tượng dang chuẩn bị lưu
                throw new InvalidArgumentException(             //throw: phát sinh ngoại lệ khi dữ liệu không hợp lệ
                    'A daily card review requires a valid card.'
                );
            }
        });
    }
}
