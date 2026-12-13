<?php

namespace App\Policies;

use App\Models\Deck;
use App\Models\User;

class DeckPolicy
{
    //Chỉ có User học  
    public function study(User $user, Deck $deck): bool {
        return $user->can('learn')
            && !$deck->trashed()
            && $deck->visibility === 'public'
            && $deck->status === 'published';
    }

    //Admin được xem trước nội dung để quản trị
    //User chỉ xem được các bộ thẻ đã công bố.
    public function view(User $user, Deck $deck): bool {
        return !$deck->trashed() && (
            $user->role === 'admin'
            || $this->study($user, $deck)
        );
    }

    //Chỉ admin được tạo bộ thẻ.
    public function create(User $user): bool {
        return $user->role === 'admin';
    }

    //Chỉ admin được sửa bộ thẻ chưa xóa mềm.
    public function update(User $user, Deck $deck): bool {
        return $user->role === 'admin'
            && !$deck->trashed();
    }

    public function delete(User $user, Deck $deck): bool {
        return $this->update($user, $deck);
    }
}
