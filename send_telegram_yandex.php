<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Настройка для приема файлов до 50 МБ
ini_set('upload_max_filesize', '50M');
ini_set('post_max_size', '50M');
ini_set('memory_limit', '128M');
ini_set('max_execution_time', '300');

// Конфигурация
$botToken = "7606214694:AAEtp4_vJjstiIcuJnkMNKEAsts971yaz1M";
$chatId = "247897777";

// ВАЖНО: Замените на ваш OAuth токен от Яндекс.Диска
// Получить можно здесь: https://yandex.ru/dev/disk/poligon/
$yandexToken = "y0__xCY5poYGNuWAyCMpIeYFjD15dqQCOlwqugfWzN2VRRedsBenbkNPafQ";

// Название папки на Яндекс.Диске для загрузки файлов
$yandexFolder = "OneMoment_Orders";

// Получаем данные формы
$name = isset($_POST['name']) ? trim($_POST['name']) : 'НЕ УКАЗАНО';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$contact = isset($_POST['contact']) ? trim($_POST['contact']) : 'НЕ УКАЗАНО';
$description = isset($_POST['description']) ? trim($_POST['description']) : 'НЕ УКАЗАНО';
$urgency = isset($_POST['urgency']) ? trim($_POST['urgency']) : 'НЕ УКАЗАНО';

// Данные доставки (если есть)
$needDelivery = isset($_POST['needDelivery']) ? 'Да' : 'Нет';
$deliveryAddress = isset($_POST['deliveryAddress']) ? trim($_POST['deliveryAddress']) : '';
$deliveryType = isset($_POST['deliveryType']) ? trim($_POST['deliveryType']) : '';
$deliveryPrice = isset($_POST['deliveryPrice']) ? trim($_POST['deliveryPrice']) : '';

// Формируем текстовое сообщение
$message = "🆕 Новая заявка с сайта\n\n";
$message .= "👤 Имя: " . $name . "\n";
if (!empty($phone)) {
    $message .= "📱 Телефон: " . $phone . "\n";
}
$message .= "💬 Контакт: " . $contact . "\n";
$message .= "⏱ Срочность: " . $urgency . "\n";
$message .= "📝 Описание:\n" . $description . "\n";

// Добавляем информацию о доставке
if ($needDelivery === 'Да') {
    $message .= "\n🚚 Доставка:\n";
    $message .= "📍 Адрес: " . $deliveryAddress . "\n";
    $message .= "⚡️ Тип: " . $deliveryType . "\n";
    $message .= "💰 Стоимость: " . $deliveryPrice . " ₽\n";
}

/**
 * Функция для загрузки файла на Яндекс.Диск
 */
function uploadToYandexDisk($filePath, $fileName, $token, $folder) {
    // Создаем папку, если её нет
    $createFolderUrl = "https://cloud-api.yandex.net/v1/disk/resources?path=" . urlencode("app:/" . $folder);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $createFolderUrl);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: OAuth ' . $token
    ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);

    // Генерируем уникальное имя файла с timestamp
    $timestamp = date('Y-m-d_H-i-s');
    $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
    $fileBaseName = pathinfo($fileName, PATHINFO_FILENAME);
    $uniqueFileName = $fileBaseName . "_" . $timestamp . "." . $fileExtension;

    // Получаем ссылку для загрузки файла
    $uploadPath = "app:/" . $folder . "/" . $uniqueFileName;
    $getUploadUrlEndpoint = "https://cloud-api.yandex.net/v1/disk/resources/upload?path=" . urlencode($uploadPath) . "&overwrite=true";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $getUploadUrlEndpoint);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: OAuth ' . $token
    ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Yandex get upload URL error: $httpCode - $response\n", FILE_APPEND);
        return false;
    }

    $uploadData = json_decode($response, true);
    if (!isset($uploadData['href'])) {
        file_put_contents('debug.log', date('Y-m-d H:i:s') . " - No upload URL in response\n", FILE_APPEND);
        return false;
    }

    $uploadUrl = $uploadData['href'];

    // Загружаем файл по полученной ссылке
    $fileContent = file_get_contents($filePath);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $uploadUrl);
    curl_setopt($ch, CURLOPT_PUT, true);
    curl_setopt($ch, CURLOPT_INFILE, fopen($filePath, 'r'));
    curl_setopt($ch, CURLOPT_INFILESIZE, filesize($filePath));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 600);
    $uploadResponse = curl_exec($ch);
    $uploadHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($uploadHttpCode < 200 || $uploadHttpCode >= 300) {
        file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Yandex upload error: $uploadHttpCode - $uploadResponse\n", FILE_APPEND);
        return false;
    }

    // Получаем публичную ссылку на файл
    $publishUrl = "https://cloud-api.yandex.net/v1/disk/resources/publish?path=" . urlencode($uploadPath);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $publishUrl);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "PUT");
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: OAuth ' . $token
    ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);

    // Получаем информацию о файле с публичной ссылкой
    $getInfoUrl = "https://cloud-api.yandex.net/v1/disk/resources?path=" . urlencode($uploadPath);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $getInfoUrl);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: OAuth ' . $token
    ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $infoResponse = curl_exec($ch);
    curl_close($ch);

    $fileInfo = json_decode($infoResponse, true);

    if (isset($fileInfo['public_url'])) {
        return $fileInfo['public_url'];
    }

    file_put_contents('debug.log', date('Y-m-d H:i:s') . " - No public URL in file info\n", FILE_APPEND);
    return false;
}

// Отправляем текстовое сообщение в Telegram
$url = "https://api.telegram.org/bot" . $botToken . "/sendMessage";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, array(
    'chat_id' => $chatId,
    'text' => $message
));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$result = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Telegram message sent - HTTP Code: $httpCode\n", FILE_APPEND);

// Обработка загруженного файла
if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
    $filePath = $_FILES['file']['tmp_name'];
    $fileName = $_FILES['file']['name'];
    $fileSize = $_FILES['file']['size'];

    // Яндекс.Диск поддерживает файлы любого размера, проверка не требуется

    // Загружаем файл на Яндекс.Диск
    $yandexUrl = uploadToYandexDisk($filePath, $fileName, $yandexToken, $yandexFolder);

    if ($yandexUrl) {
        // Отправляем ссылку на файл в Telegram
        $fileMessage = "📎 Макет от " . $name . "\n\n";
        $fileMessage .= "📁 Файл: " . $fileName . "\n";
        $fileMessage .= "💾 Размер: " . round($fileSize / 1024 / 1024, 2) . " МБ\n\n";
        $fileMessage .= "🔗 Скачать: " . $yandexUrl;

        $url = "https://api.telegram.org/bot" . $botToken . "/sendMessage";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, array(
            'chat_id' => $chatId,
            'text' => $fileMessage,
            'disable_web_page_preview' => false
        ));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $linkResult = curl_exec($ch);
        $linkHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Yandex link sent to Telegram - HTTP Code: $linkHttpCode - URL: $yandexUrl\n", FILE_APPEND);
    } else {
        // Если загрузка на Яндекс.Диск не удалась, возвращаемся к старому способу
        file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Yandex upload failed, falling back to direct Telegram upload\n", FILE_APPEND);

        $url = "https://api.telegram.org/bot" . $botToken . "/sendDocument";

        $post_fields = array(
            'chat_id' => $chatId,
            'document' => new CURLFile($filePath, mime_content_type($filePath), $fileName),
            'caption' => "📎 Макет от " . $name
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post_fields);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 600);
        $fileResult = curl_exec($ch);
        $fileHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Direct file upload - HTTP Code: $fileHttpCode\n", FILE_APPEND);
    }
}

header("Location: index.html?success=1");
exit();
?>
