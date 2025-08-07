<?php
// Скрипт установки Telegram Poll Bot

if (!file_exists(__DIR__ . '/database/schema.sql')) {
    die('Файл схемы БД не найден.');
}

require_once __DIR__ . '/src/Database.php';
$config = require __DIR__ . '/config/config.php';

try {
    $db = new \Src\Database($config['db']);
    $schema = file_get_contents(__DIR__ . '/database/schema.sql');
    $db->getPdo()->exec($schema);
    echo "\nБаза данных успешно инициализирована!\n";
} catch (Exception $e) {
    echo "Ошибка: " . $e->getMessage();
}