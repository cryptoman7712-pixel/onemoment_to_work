<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Настройка для приема файлов до 50 МБ
ini_set('upload_max_filesize', '50M');
ini_set('post_max_size', '50M');
ini_set('memory_limit', '128M');
ini_set('max_execution_time', '300');

$botToken = "7606214694:AAEtp4_vJjstiIcuJnkMNKEAsts971yaz1M";
$chatId = "247897777";

$name = isset($_POST['name']) ? trim($_POST['name']) : 'НЕ УКАЗАНО';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$contact = isset($_POST['contact']) ? trim($_POST['contact']) : 'НЕ УКАЗАНО';
$description = isset($_POST['description']) ? trim($_POST['description']) : 'НЕ УКАЗАНО';

$message = "Новая заявка с сайта\n\n";
$message .= "Имя: " . $name . "\n";
if (!empty($phone)) {
    $message .= "Телефон: " . $phone . "\n";
}
$message .= "Контакт: " . $contact . "\n";
$message .= "Описание:\n" . $description;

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

// Лог для отладки
file_put_contents('debug.log', date('Y-m-d H:i:s') . " - HTTP Code: $httpCode - Response: $result\n", FILE_APPEND);

if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
    $filePath = $_FILES['file']['tmp_name'];
    $fileName = $_FILES['file']['name'];
    $fileSize = $_FILES['file']['size'];

    // Проверка размера файла (50 МБ = 52428800 байт)
    $maxFileSize = 52428800; // 50 МБ
    if ($fileSize > $maxFileSize) {
        file_put_contents('debug.log', date('Y-m-d H:i:s') . " - Error: File too large ($fileSize bytes)\n", FILE_APPEND);
        header("Location: index.html?error=filesize");
        exit();
    }

    $url = "https://api.telegram.org/bot" . $botToken . "/sendDocument";

    $post_fields = array(
        'chat_id' => $chatId,
        'document' => new CURLFile($filePath, mime_content_type($filePath), $fileName),
        'caption' => "Макет от " . $name
    );

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post_fields);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 600); // 10 минут на загрузку больших файлов
    $fileResult = curl_exec($ch);
    $fileHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Лог для отладки загрузки файла
    file_put_contents('debug.log', date('Y-m-d H:i:s') . " - File Upload HTTP Code: $fileHttpCode - Response: $fileResult\n", FILE_APPEND);
}

header("Location: index.html?success=1");
exit();
?>