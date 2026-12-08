<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

require_once __DIR__ . '/mail_setup.php';

$arParams['EMAIL_TO'] = filter_var(getenv('IMPRO_REVIEW_EMAIL'), FILTER_VALIDATE_EMAIL) ?: '';
$arParams['EVENT_NAME'] = 'IMPRO_REVIEW_FEEDBACK';
$arParams['OK_TEXT'] = trim((string)($arParams['OK_TEXT'] ?? '')) ?: 'Спасибо! Ваш отзыв отправлен.';
$arResult['PARAMS_HASH'] = md5(serialize($arParams) . $this->GetTemplateName());
$arResult['ERROR_MESSAGE'] = [];
$arResult['VALUES'] = [
    'name' => '',
    'company' => '',
    'position' => '',
    'phone' => '',
    'message' => '',
    'policy' => false,
];

$readField = static function (string $key, int $limit = 200): string {
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = strip_tags($value);
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    return trim(mb_substr($value, 0, $limit));
};

$templateId = $arParams['EMAIL_TO'] !== '' ? improReviewMailTemplateId(SITE_ID) : 0;
$rateLimitSessionKey = 'IMPRO_REVIEW_FEEDBACK_LAST_SENT';
$lastSentAt = isset($_SESSION[$rateLimitSessionKey]) ? (int)$_SESSION[$rateLimitSessionKey] : 0;

$submittedHash = $_POST['PARAMS_HASH'] ?? null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])
    && is_string($submittedHash) && hash_equals($arResult['PARAMS_HASH'], $submittedHash)) {
    if (!check_bitrix_sessid()) {
        $arResult['ERROR_MESSAGE'][] = 'Сессия истекла. Обновите страницу и отправьте отзыв снова.';
    } elseif (array_key_exists('website', $_POST)
        && (!is_string($_POST['website']) || trim($_POST['website']) !== '')) {
        // Honeypot: behave like a successful submission without storing or sending anything.
        LocalRedirect($APPLICATION->GetCurPageParam('success=' . $arResult['PARAMS_HASH'], ['success']));
    } elseif ($lastSentAt > 0 && time() - $lastSentAt < 60) {
        $remainingSeconds = 60 - (time() - $lastSentAt);
        $arResult['ERROR_MESSAGE'][] = 'Отправить следующий отзыв можно через ' . $remainingSeconds . ' сек.';
    } else {
        $arResult['VALUES'] = [
            'name' => $readField('name'),
            'company' => $readField('company'),
            'position' => $readField('position'),
            'phone' => $readField('phone', 40),
            'message' => $readField('message', 10000),
            'policy' => isset($_POST['policy']) && $_POST['policy'] === 'Y',
        ];
        $values = $arResult['VALUES'];

        foreach (['name' => 'имя', 'company' => 'название компании', 'phone' => 'телефон'] as $key => $label) {
            if (mb_strlen($values[$key]) < 2) {
                $arResult['ERROR_MESSAGE'][] = 'Укажите ' . $label . '.';
            }
        }
        if (mb_strlen($values['message']) < 4) {
            $arResult['ERROR_MESSAGE'][] = 'Напишите текст отзыва.';
        }
        if (!$values['policy']) {
            $arResult['ERROR_MESSAGE'][] = 'Подтвердите согласие на обработку персональных данных.';
        }
        $phoneDigits = preg_replace('/\D/', '', $values['phone']);
        if ($values['phone'] !== '' && (strlen($phoneDigits) < 10 || strlen($phoneDigits) > 15)) {
            $arResult['ERROR_MESSAGE'][] = 'Укажите корректный номер телефона.';
        }

        $photos = [];
        if (isset($_FILES['photo']) && is_array($_FILES['photo']['name'] ?? null)) {
            $names = $_FILES['photo']['name'];
            if (count($names) > 5) {
                $arResult['ERROR_MESSAGE'][] = 'Вы выбрали больше 5 файлов. Выберите не более 5 фотографий.';
            } else {
                foreach ($names as $index => $name) {
                    $error = (int)($_FILES['photo']['error'][$index] ?? UPLOAD_ERR_NO_FILE);
                    if ($error === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
                        $arResult['ERROR_MESSAGE'][] = 'Размер одного или нескольких файлов превышает 2 МБ.';
                        continue;
                    }
                    if ($error !== UPLOAD_ERR_OK) {
                        $arResult['ERROR_MESSAGE'][] = 'Не удалось загрузить одну из фотографий.';
                        continue;
                    }
                    $path = $_FILES['photo']['tmp_name'][$index] ?? '';
                    $size = (int)($_FILES['photo']['size'][$index] ?? 0);
                    if ($size > 2 * 1024 * 1024) {
                        $arResult['ERROR_MESSAGE'][] = 'Размер одного или нескольких файлов превышает 2 МБ.';
                        continue;
                    }
                    if (!is_string($path) || !is_uploaded_file($path) || $size < 1) {
                        $arResult['ERROR_MESSAGE'][] = 'Не удалось загрузить одну из фотографий.';
                        continue;
                    }
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
                    $image = @getimagesize($path);
                    $allowed = [
                        'image/jpeg' => [IMAGETYPE_JPEG, 'jpg'],
                        'image/png' => [IMAGETYPE_PNG, 'png'],
                        'image/webp' => [IMAGETYPE_WEBP, 'webp'],
                    ];
                    if (!isset($allowed[$mime]) || !$image || $image[2] !== $allowed[$mime][0]
                        || $image[0] < 1 || $image[1] < 1 || $image[0] * $image[1] > 16000000) {
                        $arResult['ERROR_MESSAGE'][] = 'Прикрепите фото в формате JPEG, PNG или WebP.';
                        continue;
                    }
                    $photos[] = [
                        'path' => $path,
                        'mime' => $mime,
                        'extension' => $allowed[$mime][1],
                    ];
                }
            }
        } elseif (!empty($_FILES['photo'])) {
            $arResult['ERROR_MESSAGE'][] = 'Некорректная загрузка фотографий.';
        }

        if (!$arResult['ERROR_MESSAGE'] && !$templateId) {
            $arResult['ERROR_MESSAGE'][] = 'Не удалось подготовить отправку отзыва. Попробуйте позже.';
        }

        $fileIds = [];
        if (!$arResult['ERROR_MESSAGE'] && $photos && !function_exists('imagecreatefromstring')) {
            $arResult['ERROR_MESSAGE'][] = 'Обработка фотографий временно недоступна.';
        }

        if (!$arResult['ERROR_MESSAGE']) {
            foreach ($photos as $photo) {
                $source = @imagecreatefromstring(file_get_contents($photo['path']));
                if (!$source) {
                    $arResult['ERROR_MESSAGE'][] = 'Не удалось обработать фотографию.';
                    break;
                }
                $sanitizedPath = tempnam(sys_get_temp_dir(), 'review_');
                $saved = false;
                if ($sanitizedPath !== false) {
                    if ($photo['mime'] === 'image/jpeg') {
                        $saved = imagejpeg($source, $sanitizedPath, 85);
                    } elseif ($photo['mime'] === 'image/png') {
                        imagealphablending($source, false);
                        imagesavealpha($source, true);
                        $saved = imagepng($source, $sanitizedPath, 6);
                    } elseif (function_exists('imagewebp')) {
                        $saved = imagewebp($source, $sanitizedPath, 85);
                    }
                }
                imagedestroy($source);
                if (!$saved || !$sanitizedPath || filesize($sanitizedPath) > 2 * 1024 * 1024) {
                    if ($sanitizedPath) {
                        @unlink($sanitizedPath);
                    }
                    $arResult['ERROR_MESSAGE'][] = 'Не удалось подготовить фотографию размером до 2 МБ.';
                    break;
                }
                $fileId = CFile::SaveFile([
                    'name' => bin2hex(random_bytes(16)) . '.' . $photo['extension'],
                    'tmp_name' => $sanitizedPath,
                    'size' => filesize($sanitizedPath),
                    'type' => $photo['mime'],
                    'MODULE_ID' => 'main',
                ], 'reviews_feedback', true);
                @unlink($sanitizedPath);
                if (!$fileId) {
                    $arResult['ERROR_MESSAGE'][] = 'Не удалось прикрепить фотографию.';
                    break;
                }
                $fileIds[] = (int)$fileId;
            }
        }

        if (!$arResult['ERROR_MESSAGE']) {
            $fields = [
                'AUTHOR' => $values['name'],
                'COMPANY' => $values['company'],
                'POSITION' => $values['position'] ?: 'Не указана',
                'PHONE' => $values['phone'],
                'REVIEW_TEXT' => $values['message'],
                'PHOTO_NAMES' => $fileIds ? count($fileIds) . ' фото' : 'Не приложены',
                'CONSENT' => $values['policy'] ? 'Да' : 'Нет',
                'EMAIL_TO' => $arParams['EMAIL_TO'],
            ];
            $eventId = CEvent::Send($arParams['EVENT_NAME'], SITE_ID, $fields, 'N', $templateId, $fileIds);
            if ($eventId) {
                $_SESSION[$rateLimitSessionKey] = time();
                LocalRedirect($APPLICATION->GetCurPageParam('success=' . $arResult['PARAMS_HASH'], ['success']));
            }
            $arResult['ERROR_MESSAGE'][] = 'Не удалось отправить отзыв. Попробуйте позже.';
        }
        if ($arResult['ERROR_MESSAGE']) {
            foreach ($fileIds as $fileId) {
                CFile::Delete($fileId);
            }
        }
    }
} elseif (isset($_GET['success']) && is_string($_GET['success'])
    && hash_equals($arResult['PARAMS_HASH'], $_GET['success'])) {
    $arResult['OK_MESSAGE'] = $arParams['OK_TEXT'];
}

$this->IncludeComponentTemplate();
