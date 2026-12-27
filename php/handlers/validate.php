<?php

declare(strict_types=1);

date_default_timezone_set('Europe/Moscow');

class Validate
{
    private const BOOKING_HOURS = [
        '10:00',
        '11:00',
        '12:00',
        '13:00',
        '14:00',
        '15:00',
        '16:00',
        '17:00',
        '18:00',
        '19:00',
        '20:00',
        '21:00',
        '22:00',
    ];

    private const MIN_GUESTS = 1;
    private const MAX_GUESTS = 6;
    private const MAX_BOOKING_DAYS = 7;

    private function __construct()
    {
    }

    public static function clean(string $data): string
    {
        return trim(strip_tags($data));
    }

    public static function email(string $email): bool
    {
        return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function phone(string $phone): bool
    {
        return preg_match(
            '/^\+7\s\(\d{3}\)\s\d{3}-\d{2}-\d{2}$/',
            trim($phone)
        ) === 1;
    }

    public static function string(string $value, int $minLength = 1): bool
    {
        if ($minLength < 0) {
            return false;
        }

        return mb_strlen(trim($value), 'UTF-8') >= $minLength;
    }

    public static function bookingDate(string $date): bool
    {
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = DateTimeImmutable::getLastErrors();

        if (
            $parsedDate === false
            || (
                $errors !== false
                && (
                    $errors['warning_count'] > 0
                    || $errors['error_count'] > 0
                )
            )
            || $parsedDate->format('Y-m-d') !== $date
        ) {
            return false;
        }

        $today = new DateTimeImmutable('today');
        $maxDate = $today->modify(
            '+' . self::MAX_BOOKING_DAYS . ' days'
        );

        return $parsedDate >= $today && $parsedDate <= $maxDate;
    }

    public static function bookingTime(string $time): bool
    {
        return in_array($time, self::BOOKING_HOURS, true);
    }

    public static function bookingDateTime(
        string $date,
        string $time
    ): bool {
        if (
            !self::bookingDate($date)
            || !self::bookingTime($time)
        ) {
            return false;
        }

        $bookingDateTime = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i',
            $date . ' ' . $time
        );

        $errors = DateTimeImmutable::getLastErrors();

        if (
            $bookingDateTime === false
            || (
                $errors !== false
                && (
                    $errors['warning_count'] > 0
                    || $errors['error_count'] > 0
                )
            )
        ) {
            return false;
        }

        return $bookingDateTime > new DateTimeImmutable();
    }

    public static function guestsCount(mixed $count): bool
    {
        if (is_int($count)) {
            $value = $count;
        } elseif (
            is_string($count)
            && preg_match('/^\d+$/', $count) === 1
        ) {
            $value = (int) $count;
        } else {
            return false;
        }

        return $value >= self::MIN_GUESTS
            && $value <= self::MAX_GUESTS;
    }
}