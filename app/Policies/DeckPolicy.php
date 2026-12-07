<?php

namespace App\Policies;

use App\Models\Deck;
use App\Models\User;

class DeckPolicy
{
    public function study(User $user, Deck $deck): bool {
        return !$deck->trashed()
            && $deck->visibility === 'public'
            && $deck->status === 'published';
    }

    public function view(User $user, Deck $deck): bool {
        return !$deck->trashed() && (
            $user->role === 'admin'
            || $this->study($user, $deck)
        );
    }

    public function create(User $user): bool {
        return $user->role === 'admin';
    }

    public function update(User $user, Deck $deck): bool {
        return $user->role === 'admin'
            && !$deck->trashed();
    }

    public function delete(User $user, Deck $deck): bool {
        return $this->update($user, $deck);
    }
}
