<?php
$botToken = "7606214694:AAEtp4_vJjstiIcuJnkMNKEAsts971yaz1M";
$chatId = "247897777";

$url = "https://api.telegram.org/bot" . $botToken . "/sendMessage";
$data = array(
    'chat_id' => $chatId,
    'text' => 'Тестовое сообщение с сайта'
);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$result = curl_exec($ch);
curl_close($ch);

echo "<pre>";
print_r(json_decode($result, true));
echo "</pre>";
?>