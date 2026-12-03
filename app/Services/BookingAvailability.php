<?php

namespace App\Services;

use Carbon\CarbonImmutable;

class BookingAvailability
{
    private const OPENING_MINUTES = 9 * 60;

    private const CLOSING_MINUTES = 17 * 60;

    private const SLOT_MINUTES = 30;

    public function startTimes(bool $specialHours = false): array
    {
        $opening = $specialHours ? 0 : self::OPENING_MINUTES;
        $closing = $specialHours ? 24 * 60 - 2 * self::SLOT_MINUTES : self::CLOSING_MINUTES - self::SLOT_MINUTES;

        return $this->timesBetween($opening, $closing);
    }

    public function endTimes(bool $specialHours = false): array
    {
        $opening = $specialHours ? self::SLOT_MINUTES : self::OPENING_MINUTES + self::SLOT_MINUTES;
        $closing = $specialHours ? 24 * 60 - self::SLOT_MINUTES : self::CLOSING_MINUTES;

        return $this->timesBetween($opening, $closing);
    }

    public function isOutsideRegularHours(string $startTime, string $endTime): bool
    {
        return $startTime < '09:00' || $endTime > '17:00';
    }

    public function defaultSlot(): array
    {
        $start = CarbonImmutable::now(config('app.timezone'))->addMinutes(15);
        $minutes = ((int) $start->format('H') * 60) + (int) $start->format('i');

        if ($minutes < self::OPENING_MINUTES) {
            $start = $start->setTime(9, 0);
        } else {
            $minutes = (int) ceil($minutes / self::SLOT_MINUTES) * self::SLOT_MINUTES;
            if ($minutes > self::CLOSING_MINUTES - self::SLOT_MINUTES) {
                $start = $start->addDay()->setTime(9, 0);
            } else {
                $start = $start->setTime(intdiv($minutes, 60), $minutes % 60);
            }
        }

        $endMinutes = min(
            ((int) $start->format('H') * 60) + (int) $start->format('i') + 60,
            self::CLOSING_MINUTES
        );

        return [
            'date' => $start->format('Y-m-d'),
            'start' => $start->format('H:i'),
            'end' => sprintf('%02d:%02d', intdiv($endMinutes, 60), $endMinutes % 60),
        ];
    }

    public function label(string $time): string
    {
        $parsed = CarbonImmutable::createFromFormat('!H:i', $time, config('app.timezone'));

        return $parsed->format('g:i').((int) $parsed->format('G') < 12 ? ' a. m.' : ' p. m.');
    }

    private function timesBetween(int $start, int $end): array
    {
        $times = [];
        for ($minutes = $start; $minutes <= $end; $minutes += self::SLOT_MINUTES) {
            $times[] = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
        }

        return $times;
    }
}
