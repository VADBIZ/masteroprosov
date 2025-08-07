<?php
/**
 * МастерОпросов - Конфигурация проекта
 * 
 * @version 2.0
 * @author Вербецкий Александр
 */

// Предотвращение прямого доступа
if (!defined('POLL_BOT_ACCESS')) {
    die('Access denied');
}

// === ОСНОВНЫЕ НАСТРОЙКИ ===
define('BOT_TOKEN', '8446601550:AAGjZ0DF5ioCbjKyEz5KgsoAUC0ImSKrzJs');
define('BOT_USERNAME', 'masteroprosov_bot'); // Замените на актуальный username
define('WEBHOOK_URL', 'https://vadev.ru/pool/public/webhook.php');

// === БАЗА ДАННЫХ ===
define('DB_HOST', 'p798695.mysql.ihc.ru');
define('DB_NAME', 'p798695_pool');
define('DB_USER', 'p798695_pool');
define('DB_PASS', 'GfmW5y3ZQW');
define('DB_CHARSET', 'utf8mb4');

// === НАСТРОЙКИ ПРИЛОЖЕНИЯ ===
define('ADMIN_USER_ID', 815875142); // Ваш Telegram ID для админ-доступа
define('RESULTS_PER_PAGE', 50); // Количество результатов на страницу
define('SESSION_TIMEOUT', 3600); // Таймаут сессии в секундах (1 час)

// === БЕЗОПАСНОСТЬ ===
define('API_SECRET_KEY', 'HV9Oi~Y\:KFQDGl');
define('MAX_MESSAGE_LENGTH', 4096); // Максимальная длина сообщения Telegram
define('MAX_OPTION_LENGTH', 100); // Максимальная длина варианта ответа
define('MAX_QUESTION_LENGTH', 1000); // Максимальная длина вопроса
define('MAX_POLL_TITLE_LENGTH', 255); // Максимальная длина названия опроса

// === ПУТИ ===
define('ROOT_PATH', dirname(__DIR__));
define('SRC_PATH', ROOT_PATH . '/src');
define('HANDLERS_PATH', ROOT_PATH . '/handlers');
define('TEMPLATES_PATH', ROOT_PATH . '/templates');
define('LOGS_PATH', ROOT_PATH . '/logs');
define('ASSETS_PATH', ROOT_PATH . '/assets');

// === УВЕДОМЛЕНИЯ ===
define('ENABLE_NOTIFICATIONS', true); // Включить уведомления создателям
define('NOTIFICATION_DELAY', 300); // Задержка между уведомлениями (5 минут)

// === ЭКСПОРТ ===
define('EXPORT_MEMORY_LIMIT', '256M'); // Лимит памяти для экспорта
define('EXPORT_TIME_LIMIT', 300); // Лимит времени для экспорта (5 минут)

// === КЭШИРОВАНИЕ ===
define('ENABLE_CACHE', true);
define('CACHE_TTL', 300); // Время жизни кэша (5 минут)
define('CACHE_PATH', ROOT_PATH . '/cache');

// === РЕЖИМ РАЗРАБОТКИ ===
define('DEBUG_MODE', false); // Включить для отладки
define('LOG_LEVEL', 'ERROR'); // DEBUG, INFO, WARNING, ERROR

// === TELEGRAM API ===
define('TELEGRAM_API_URL', 'https://api.telegram.org/bot' . BOT_TOKEN . '/');
define('MAX_RETRIES', 3); // Количество повторных попыток при ошибках
define('REQUEST_TIMEOUT', 30); // Таймаут запросов к Telegram API

// === ФУНКЦИИ КОНФИГУРАЦИИ ===

/**
 * Получить URL вебхука
 */
function getWebhookUrl() {
    return WEBHOOK_URL;
}

/**
 * Получить строку подключения к БД
 */
function getDatabaseDSN() {
    return sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );
}

/**
 * Проверить режим отладки
 */
function isDebugMode() {
    return DEBUG_MODE === true;
}

/**
 * Получить настройки для PDO
 */
function getPDOOptions() {
    return [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
    ];
}

/**
 * Валидация конфигурации
 */
function validateConfig() {
    $errors = [];
    
    if (empty(BOT_TOKEN)) {
        $errors[] = 'BOT_TOKEN не может быть пустым';
    }
    
    if (empty(WEBHOOK_URL)) {
        $errors[] = 'WEBHOOK_URL не может быть пустым';
    }
    
    if (empty(DB_HOST) || empty(DB_NAME) || empty(DB_USER)) {
        $errors[] = 'Настройки БД не могут быть пустыми';
    }
    
    if (!empty($errors)) {
        throw new InvalidArgumentException('Ошибки конфигурации: ' . implode(', ', $errors));
    }
}

// Автоматическая валидация при загрузке конфига
if (defined('POLL_BOT_ACCESS')) {
    try {
        validateConfig();
    } catch (Exception $e) {
        if (isDebugMode()) {
            die('Configuration Error: ' . $e->getMessage());
        } else {
            error_log('Configuration Error: ' . $e->getMessage());
        }
    }
}