<?php
require_once __DIR__ . '/../vendor/autoload.php';
$config = require __DIR__ . '/../config/config.php';

use Src\Database;
use Src\TelegramBot;
use Src\PollManager;
use Src\NotificationManager;
use Src\PollAnalytics;
use Src\PollExporter;
use Handlers\CommandHandler;
use Handlers\MessageHandler;
use Handlers\CallbackHandler;

$db = new Database($config['db']);
$bot = new TelegramBot($config['telegram']['token']);
$pollManager = new PollManager($db->getPdo());
$notificationManager = new NotificationManager($db->getPdo(), $bot);
$analytics = new PollAnalytics($db->getPdo());
$exporter = new PollExporter($db->getPdo());

$commandHandler = new CommandHandler($bot, $pollManager, $analytics, $exporter, $db);
$messageHandler = new MessageHandler($bot, $pollManager, $db);
$callbackHandler = new CallbackHandler($bot, $pollManager, $db);

$update = json_decode(file_get_contents('php://input'), true);

if (isset($update['message'])) {
    $user = $update['message']['from'];
    $text = $update['message']['text'] ?? '';
    if (strpos($text, '/') === 0) {
        $commandHandler->handle($user, $text);
    } else {
        $messageHandler->handle($user, $text);
    }
} elseif (isset($update['callback_query'])) {
    $callbackHandler->handle($update['callback_query']);
}