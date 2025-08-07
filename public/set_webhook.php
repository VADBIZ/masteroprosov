<?php
require_once __DIR__ . '/../vendor/autoload.php';
$config = require __DIR__ . '/../config/config.php';
use Src\TelegramBot;

$bot = new TelegramBot($config['telegram']['token']);
$url = 'https://yourdomain.com/public/webhook.php'; // Укажите свой домен!
$result = $bot->setWebhook($url);
echo '<pre>' . print_r($result, true) . '</pre>';