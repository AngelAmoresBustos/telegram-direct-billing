<?php
require_once 'config.php';

$webhookUrl = 'https://factura50.com/app/telegram/webhook.php';

$url = API_URL . "setWebhook?url=" . urlencode($webhookUrl);

$response = file_get_contents($url);

echo $response;
?>
