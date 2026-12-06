<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

class StreakService
{
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';
    public function calculate(
        array $completedDates,
        CarbonImmutable $now
    ): array {
        $today = $now
            ->setTimezone(self::TIMEZONE)
            ->startOfDay();

        $yesterday = $today
            ->subDay()
            ->toDateString();

        $todayDate = $today->toDateString();

        $dates = [];

        foreach($completedDates as $date) {
            if(!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
                throw new InvalidArgumentException(
                    'Invalid study date.'
                );
            }

            [$year, $month, $day] = array_map('intval', explode('-', $date));

            if(!checkdate($month, $day, $year)) {
                throw new InvalidArgumentException(
                    'Invalid study date.'
                );
            }
            if($date <= $todayDate) {
                $dates[] = $date;
            }
        }

        $dates = array_values(array_unique($dates));
        sort($dates, SORT_STRING);

        $previous = null;
        $run = 0;
        $longest = 0;

        foreach($dates as $date) {
            if(
                $previous !== null && $previous->addDay()->toDateString() === $date
            ) {
                $run++;
            } else {
                $run = 1;
            }

            $longest = max($longest, $run);
            $previous = CarbonImmutable::parse($date, self::TIMEZONE);
        }

        $lastDate = $previous?->toDateString();

        $current = in_array($lastDate, [$todayDate, $yesterday], true) ? $run : 0;

        return [
            'current_streak' => $current,
            'longest_streak' => $longest,
        ];
    }

    public function getForUser(User $user, CarbonImmutable $now): array {
        if(!$user->exists || $user->getKey() === null) {
            throw new InvalidArgumentException(
                'A persisted user is required.'
            );
        }

        $today = $now
            ->setTimezone(self::TIMEZONE)
            ->toDateString();

        $completedDates = $user->dailyStudyGoals()
            ->whereNotNull('completed_at')
            ->where('study_date','<=',$today)
            ->toBase()
            ->pluck('study_date')
            ->all();

        return $this->calculate($completedDates, $now);
    }
}
