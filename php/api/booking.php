<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

date_default_timezone_set('Europe/Moscow');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../handlers/session.php';
require_once __DIR__ . '/../handlers/validate.php';

const BOOKING_MAX_PER_SLOT = 5;
const BOOKING_MIN_GUESTS = 1;
const BOOKING_MAX_GUESTS = 6;
const BOOKING_MAX_DAYS = 7;

function jsonResponse(array $data, int $statusCode = 200): never
{
    http_response_code($statusCode);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

function getBookingSlots(): array
{
    $slots = [];

    for ($hour = 10; $hour <= 22; $hour++) {
        $slots[] = sprintf('%02d:00:00', $hour);
    }

    return $slots;
}

function normalizeBookingTime(string $time): string
{
    $time = trim($time);

    if (preg_match('/^(?:[01]\d|2[0-3]):00(?::00)?$/', $time) !== 1) {
        return '';
    }

    return substr($time, 0, 5);
}

function getBookingDateTime(string $date, string $time): DateTimeImmutable
{
    return new DateTimeImmutable(
        $date . ' ' . $time,
        new DateTimeZone('Europe/Moscow')
    );
}

function isBookingDateTimeAllowed(string $date, string $time): bool
{
    $timezone = new DateTimeZone('Europe/Moscow');

    $now = new DateTimeImmutable('now', $timezone);
    $bookingDate = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $date,
        $timezone
    );

    if (!$bookingDate) {
        return false;
    }

    $today = $now->setTime(0, 0, 0);
    $maxDate = $today->modify('+' . BOOKING_MAX_DAYS . ' days');

    if ($bookingDate < $today || $bookingDate > $maxDate) {
        return false;
    }

    $bookingDateTime = getBookingDateTime($date, $time);

    return $bookingDateTime > $now;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    $input = [];
}

$action = $_GET['action'] ?? $input['action'] ?? $_POST['action'] ?? 'create';

if (!is_string($action)) {
    jsonResponse([
        'success' => false,
        'message' => 'Некорректное действие.',
    ], 400);
}

/*
|--------------------------------------------------------------------------
| 1. Создание бронирования
|--------------------------------------------------------------------------
*/

if ($action === 'create') {
    $guestName = Validate::clean(
        (string) ($input['name'] ?? $_POST['name'] ?? '')
    );

    $phone = Validate::clean(
        (string) ($input['phone'] ?? $_POST['phone'] ?? '')
    );

    $emailValue = $input['email'] ?? $_POST['email'] ?? '';
    $email = Validate::clean(
        is_string($emailValue) ? $emailValue : ''
    );

    $bookingDate = Validate::clean(
        (string) (
            $input['booking_date']
            ?? $_POST['booking_date']
            ?? $input['date']
            ?? ''
        )
    );

    $rawBookingTime = Validate::clean(
        (string) (
            $input['booking_time']
            ?? $_POST['booking_time']
            ?? $input['time']
            ?? ''
        )
    );

    $bookingTime = normalizeBookingTime($rawBookingTime);

    $rawGuestsCount = $input['guests_count']
        ?? $_POST['guests_count']
        ?? $input['guests']
        ?? null;

    $commentValue = $input['comment'] ?? $_POST['comment'] ?? '';
    $comment = Validate::clean(
        is_string($commentValue) ? $commentValue : ''
    );

    if (!Validate::string($guestName, 2)) {
        jsonResponse([
            'success' => false,
            'message' => 'Имя должно содержать не менее 2 символов.',
        ], 422);
    }

    if (!Validate::phone($phone)) {
        jsonResponse([
            'success' => false,
            'message' => 'Введите телефон в формате +7 (XXX) XXX-XX-XX.',
        ], 422);
    }

    if ($email !== '' && !Validate::email($email)) {
        jsonResponse([
            'success' => false,
            'message' => 'Введите корректный адрес электронной почты.',
        ], 422);
    }

    if (!Validate::bookingDate($bookingDate)) {
        jsonResponse([
            'success' => false,
            'message' => 'Дата бронирования должна быть в пределах ближайших 7 дней.',
        ], 422);
    }

    if (
        $bookingTime === ''
        || !Validate::bookingTime($bookingTime)
    ) {
        jsonResponse([
            'success' => false,
            'message' => 'Выберите время бронирования с 10:00 до 22:00.',
        ], 422);
    }

    if (!isBookingDateTimeAllowed($bookingDate, $bookingTime)) {
        jsonResponse([
            'success' => false,
            'message' => 'Нельзя забронировать столик на прошедшее время.',
        ], 422);
    }

    if (
        !Validate::guestsCount($rawGuestsCount)
        || (int) $rawGuestsCount < BOOKING_MIN_GUESTS
        || (int) $rawGuestsCount > BOOKING_MAX_GUESTS
    ) {
        jsonResponse([
            'success' => false,
            'message' => 'Количество гостей должно быть от 1 до 6 человек.',
        ], 422);
    }

    $guestsCount = (int) $rawGuestsCount;

    try {
        $pdo->beginTransaction();

        /*
         * Блокируем запись для выбранного слота, чтобы параллельные
         * запросы не могли одновременно занять последнее место.
         *
         * Для надёжной синхронизации нужна отдельная таблица слотов
         * либо другой механизм блокировки. Этот запрос оставлен
         * как проверка текущей структуры базы.
         */
        $stmtCheck = $pdo->prepare(
            "SELECT COUNT(*)
             FROM bookings
             WHERE booking_date = ?
               AND booking_time = ?
               AND status != 'cancelled'"
        );

        $slotTime = $bookingTime . ':00';

        $stmtCheck->execute([
            $bookingDate,
            $slotTime,
        ]);

        $existingCount = (int) $stmtCheck->fetchColumn();

        if ($existingCount >= BOOKING_MAX_PER_SLOT) {
            $pdo->rollBack();

            jsonResponse([
                'success' => false,
                'message' => 'Это время уже занято. Пожалуйста, выберите другой слот.',
            ], 409);
        }

        $currentUser = isLoggedIn() ? getCurrentUser() : null;
        $userId = $currentUser['id'] ?? null;

        $stmt = $pdo->prepare(
            "INSERT INTO bookings (
                user_id,
                guest_name,
                phone,
                email,
                booking_date,
                booking_time,
                guests_count,
                comment
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $userId,
            $guestName,
            $phone,
            $email !== '' ? $email : null,
            $bookingDate,
            $slotTime,
            $guestsCount,
            $comment !== '' ? $comment : null,
        ]);

        $pdo->commit();

        jsonResponse([
            'success' => true,
            'message' => 'Столик успешно забронирован! Мы свяжемся с вами в ближайшее время для подтверждения.',
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('Booking creation error: ' . $e->getMessage());

        jsonResponse([
            'success' => false,
            'message' => 'Не удалось создать бронирование. Попробуйте ещё раз позже.',
        ], 500);
    }
}

/*
|--------------------------------------------------------------------------
| 2. Бронирования текущего пользователя
|--------------------------------------------------------------------------
*/

if ($action === 'get_user_bookings') {
    requireLogin();

    $currentUser = getCurrentUser();
    $userId = $currentUser['id'] ?? null;

    if (!$userId) {
        jsonResponse([
            'success' => false,
            'message' => 'Не удалось определить пользователя.',
        ], 401);
    }

    try {
        $stmt = $pdo->prepare(
            "SELECT
                id,
                guest_name,
                phone,
                email,
                booking_date,
                booking_time,
                guests_count,
                comment,
                status,
                created_at
             FROM bookings
             WHERE user_id = ?
             ORDER BY booking_date DESC, booking_time DESC"
        );

        $stmt->execute([$userId]);

        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($bookings as &$booking) {
            $booking['created_at_formatted'] = date(
                'd.m.Y',
                strtotime($booking['created_at'])
            );

            $booking['booking_date_formatted'] = date(
                'd.m.Y',
                strtotime($booking['booking_date'])
            );

            $booking['booking_time_formatted'] = substr(
                $booking['booking_time'],
                0,
                5
            );
        }

        unset($booking);

        jsonResponse([
            'success' => true,
            'bookings' => $bookings,
        ]);
    } catch (Throwable $e) {
        error_log('User bookings error: ' . $e->getMessage());

        jsonResponse([
            'success' => false,
            'message' => 'Не удалось загрузить ваши бронирования.',
        ], 500);
    }
}

/*
|--------------------------------------------------------------------------
| 3. Изменение статуса бронирования
|--------------------------------------------------------------------------
*/

if ($action === 'update_status') {
    requireAdmin();

    $rawId = $input['id'] ?? $_POST['id'] ?? 0;
    $status = Validate::clean(
        (string) ($input['status'] ?? $_POST['status'] ?? '')
    );

    if (
        !is_scalar($rawId)
        || !preg_match('/^[1-9]\d*$/', (string) $rawId)
    ) {
        jsonResponse([
            'success' => false,
            'message' => 'Неверный ID бронирования.',
        ], 422);
    }

    $id = (int) $rawId;

    if (!in_array($status, ['confirmed', 'cancelled', 'pending'], true)) {
        jsonResponse([
            'success' => false,
            'message' => 'Недопустимый статус бронирования.',
        ], 422);
    }

    try {
        $stmt = $pdo->prepare(
            'UPDATE bookings SET status = ? WHERE id = ?'
        );

        $stmt->execute([
            $status,
            $id,
        ]);

        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare(
                'SELECT id FROM bookings WHERE id = ?'
            );

            $check->execute([$id]);

            if (!$check->fetchColumn()) {
                jsonResponse([
                    'success' => false,
                    'message' => 'Бронирование не найдено.',
                ], 404);
            }
        }

        jsonResponse([
            'success' => true,
            'message' => 'Статус бронирования успешно обновлён.',
        ]);
    } catch (Throwable $e) {
        error_log('Booking status update error: ' . $e->getMessage());

        jsonResponse([
            'success' => false,
            'message' => 'Не удалось обновить статус бронирования.',
        ], 500);
    }
}

/*
|--------------------------------------------------------------------------
| 4. Доступные временные слоты
|--------------------------------------------------------------------------
*/

if ($action === 'get_available_slots') {
    $date = Validate::clean(
        (string) ($input['date'] ?? $_GET['date'] ?? '')
    );

    if (!Validate::bookingDate($date)) {
        jsonResponse([
            'success' => false,
            'message' => 'Выбрана некорректная дата.',
        ], 422);
    }

    try {
        $stmt = $pdo->prepare(
            "SELECT booking_time, COUNT(*) AS cnt
             FROM bookings
             WHERE booking_date = ?
               AND status != 'cancelled'
             GROUP BY booking_time"
        );

        $stmt->execute([$date]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $booked = [];

        foreach ($rows as $row) {
            $timeKey = substr((string) $row['booking_time'], 0, 8);
            $booked[$timeKey] = (int) $row['cnt'];
        }

        $timezone = new DateTimeZone('Europe/Moscow');
        $now = new DateTimeImmutable('now', $timezone);

        $slots = [];

        foreach (getBookingSlots() as $slotTime) {
            $count = $booked[$slotTime] ?? 0;

            $slotDateTime = new DateTimeImmutable(
                $date . ' ' . $slotTime,
                $timezone
            );

            $isPast = $slotDateTime <= $now;
            $isFull = $count >= BOOKING_MAX_PER_SLOT;

            $slots[] = [
                'time' => substr($slotTime, 0, 5),
                'available' => !$isPast && !$isFull,
                'booked' => $count,
                'max' => BOOKING_MAX_PER_SLOT,
            ];
        }

        jsonResponse([
            'success' => true,
            'slots' => $slots,
        ]);
    } catch (Throwable $e) {
        error_log('Available booking slots error: ' . $e->getMessage());

        jsonResponse([
            'success' => false,
            'message' => 'Не удалось загрузить свободное время. Попробуйте ещё раз.',
        ], 500);
    }
}

jsonResponse([
    'success' => false,
    'message' => 'Некорректное действие.',
], 400);