<?php
declare(strict_types=1);

/**
 * API загрузки изображений блюд.
 *
 * Разрешает администраторам загружать изображения
 * в директорию images/.
 *
 * Разрешённые форматы: JPEG, PNG, WEBP.
 * Максимальный размер: 5 МБ.
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../handlers/session.php';

/**
 * Отправляет JSON-ответ и завершает выполнение.
 */
function uploadResponse(
    bool $success,
    string $message,
    int $httpCode = 200,
    array $extra = []
): void {
    http_response_code($httpCode);

    echo json_encode(
        array_merge([
            'success' => $success,
            'message' => $message
        ], $extra),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

/**
 * Записывает техническую информацию в журнал сервера.
 */
function uploadLog(string $message): void
{
    error_log('[Image Upload API] ' . $message);
}

/**
 * Проверяет, что загруженный файл является корректным
 * изображением разрешённого формата.
 */
function validateUploadedImage(array $file): array
{
    if (!isset($file['error']) || !is_int($file['error'])) {
        uploadResponse(
            false,
            'Некорректные данные загруженного файла',
            400
        );
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                uploadResponse(
                    false,
                    'Размер файла превышает допустимый лимит',
                    413
                );

            case UPLOAD_ERR_PARTIAL:
                uploadResponse(
                    false,
                    'Файл загружен не полностью. Попробуйте ещё раз',
                    400
                );

            case UPLOAD_ERR_NO_FILE:
                uploadResponse(
                    false,
                    'Выберите изображение для загрузки',
                    400
                );

            case UPLOAD_ERR_NO_TMP_DIR:
                uploadLog('На сервере отсутствует временная директория');

                uploadResponse(
                    false,
                    'Ошибка конфигурации сервера при загрузке файла',
                    500
                );

            case UPLOAD_ERR_CANT_WRITE:
                uploadLog('PHP не смог записать загруженный файл на диск');

                uploadResponse(
                    false,
                    'Не удалось сохранить файл на сервере',
                    500
                );

            case UPLOAD_ERR_EXTENSION:
                uploadResponse(
                    false,
                    'Загрузка файла заблокирована сервером',
                    400
                );

            default:
                uploadResponse(
                    false,
                    'Произошла ошибка при загрузке файла',
                    400
                );
        }
    }

    if (
        !isset($file['tmp_name'], $file['size'], $file['name']) ||
        !is_string($file['tmp_name']) ||
        !is_string($file['name']) ||
        !is_numeric($file['size'])
    ) {
        uploadResponse(
            false,
            'Некорректные данные загруженного файла',
            400
        );
    }

    $tmpPath = $file['tmp_name'];
    $fileSize = (int) $file['size'];

    if ($fileSize <= 0) {
        uploadResponse(
            false,
            'Загруженный файл пуст',
            400
        );
    }

    $maxSize = 5 * 1024 * 1024;

    if ($fileSize > $maxSize) {
        uploadResponse(
            false,
            'Размер файла превышает лимит 5 МБ',
            413
        );
    }

    /*
     * Дополнительно проверяем, что файл действительно
     * был загружен через HTTP POST.
     */
    if (!is_uploaded_file($tmpPath)) {
        uploadResponse(
            false,
            'Не удалось подтвердить источник загруженного файла',
            400
        );
    }

    /*
     * Определяем MIME-тип по содержимому файла,
     * а не по расширению или имени, присланному клиентом.
     */
    if (!class_exists('finfo')) {
        uploadLog('Расширение PHP fileinfo недоступно');

        uploadResponse(
            false,
            'Сервер не поддерживает проверку типа файла',
            500
        );
    }

    try {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($tmpPath);
    } catch (Throwable $e) {
        uploadLog('Ошибка определения MIME-типа: ' . $e->getMessage());

        uploadResponse(
            false,
            'Не удалось проверить формат изображения',
            500
        );
    }

    if (!is_string($mimeType)) {
        uploadResponse(
            false,
            'Не удалось определить формат изображения',
            400
        );
    }

    /*
     * Разрешённые форматы и соответствующие расширения.
     * Расширение исходного имени файла не используется.
     */
    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowedTypes[$mimeType])) {
        uploadResponse(
            false,
            'Недопустимый тип файла. Разрешены только JPG, PNG и WEBP',
            415
        );
    }

    /*
     * Проверяем структуру изображения.
     * Это дополнительная проверка, а не полная гарантия
     * безопасности декодера изображения.
     */
    $imageInfo = @getimagesize($tmpPath);

    if (
        $imageInfo === false ||
        !isset($imageInfo['mime']) ||
        $imageInfo['mime'] !== $mimeType
    ) {
        uploadResponse(
            false,
            'Файл не является корректным изображением',
            400
        );
    }

    /*
     * Защита от чрезмерно больших изображений,
     * которые могут потребовать слишком много памяти
     * при последующей обработке.
     */
    $maxDimension = 12000;

    $width = (int) ($imageInfo[0] ?? 0);
    $height = (int) ($imageInfo[1] ?? 0);

    if (
        $width <= 0 ||
        $height <= 0 ||
        $width > $maxDimension ||
        $height > $maxDimension
    ) {
        uploadResponse(
            false,
            'Недопустимые размеры изображения',
            400
        );
    }

    return [
        'mime' => $mimeType,
        'extension' => $allowedTypes[$mimeType],
        'size' => $fileSize,
        'width' => $width,
        'height' => $height
    ];
}

/* =========================================================
   1. Проверка авторизации
   ========================================================= */

/*
 * Предполагается, что requireAdmin() определена
 * в handlers/session.php и самостоятельно завершает
 * запрос, если пользователь не является администратором.
 */
requireAdmin();

/* =========================================================
   2. Проверка HTTP-метода
   ========================================================= */

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');

    uploadResponse(
        false,
        'Недопустимый метод запроса',
        405
    );
}

/* =========================================================
   3. Проверка наличия файла
   ========================================================= */

if (!isset($_FILES['image']) || !is_array($_FILES['image'])) {
    uploadResponse(
        false,
        'Выберите изображение для загрузки',
        400
    );
}

$file = $_FILES['image'];

/* =========================================================
   4. Проверка содержимого изображения
   ========================================================= */

$image = validateUploadedImage($file);

/* =========================================================
   5. Подготовка директории загрузки
   ========================================================= */

/*
 * Структура предполагается следующая:
 *
 * project/
 * ├── images/
 * └── php/
 *     ├── api/
 *     │   └── upload.php
 *     ├── config/
 *     │   └── db.php
 *     └── handlers/
 *         └── session.php
 *
 * Если файл API находится в php/api/,
 * путь dirname(__DIR__, 2) указывает на корень проекта.
 */
$projectRoot = dirname(__DIR__, 2);
$uploadDir = $projectRoot . DIRECTORY_SEPARATOR . 'images';

if (!is_dir($uploadDir)) {
    if (
        !@mkdir($uploadDir, 0755, true) &&
        !is_dir($uploadDir)
    ) {
        uploadLog('Не удалось создать директорию: ' . $uploadDir);

        uploadResponse(
            false,
            'Не удалось подготовить папку для загрузки',
            500
        );
    }
}

/*
 * Проверяем, что директория существует и доступна
 * для записи пользователю, от имени которого работает PHP.
 */
if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
    uploadLog('Директория недоступна для записи: ' . $uploadDir);

    uploadResponse(
        false,
        'Папка для загрузки недоступна для записи',
        500
    );
}

/* =========================================================
   6. Генерация уникального имени
   ========================================================= */

try {
    $randomName = bin2hex(random_bytes(16));
} catch (Throwable $e) {
    uploadLog('Не удалось создать случайное имя файла: ' . $e->getMessage());

    uploadResponse(
        false,
        'Не удалось подготовить файл к сохранению',
        500
    );
}

$extension = $image['extension'];
$newFilename = $randomName . '.' . $extension;

$destination = $uploadDir . DIRECTORY_SEPARATOR . $newFilename;

/*
 * Проверка коллизии имени. При использовании 128-битного
 * случайного имени совпадение крайне маловероятно,
 * но проверка исключает перезапись существующего файла.
 */
if (file_exists($destination)) {
    uploadLog('Обнаружено совпадение имени файла');

    uploadResponse(
        false,
        'Не удалось создать уникальное имя файла. Попробуйте ещё раз',
        500
    );
}

/* =========================================================
   7. Сохранение файла
   ========================================================= */

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    uploadLog('Не удалось переместить временный файл в директорию назначения');

    uploadResponse(
        false,
        'Не удалось сохранить файл на сервере',
        500
    );
}

/*
 * Устанавливаем права доступа для чтения файла.
 * Если операция не удалась, файл всё равно может быть
 * доступен в зависимости от настроек сервера.
 */
if (!@chmod($destination, 0644)) {
    uploadLog('Не удалось установить права доступа для файла: ' . $newFilename);
}

/* =========================================================
   8. Успешный ответ
   ========================================================= */

uploadResponse(
    true,
    'Изображение успешно загружено',
    201,
    [
        'image_path' => 'images/' . $newFilename,
        'file' => [
            'name' => $newFilename,
            'type' => $image['mime'],
            'size' => $image['size'],
            'width' => $image['width'],
            'height' => $image['height']
        ]
    ]
);