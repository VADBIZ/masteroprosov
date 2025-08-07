<?php
/**
 * МастерОпросов - Система уведомлений
 * @version 2.0
 * @author Вербецкий Александр
 */

defined('POLL_BOT_ACCESS') or die('Access denied');

namespace Src;

use PDO;

class NotificationManager {
    private $pdo;
    private $bot;
    public function __construct(PDO $pdo, TelegramBot $bot) {
        $this->pdo = $pdo;
        $this->bot = $bot;
    }
    public function send($userId, $type, $title, $message, $data = []) {
        $stmt = $this->pdo->prepare("INSERT INTO notifications (user_id, type, title, message, data, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$userId, $type, $title, $message, json_encode($data)]);
        $this->bot->sendMessage($userId, $title . "\n" . $message);
    }
    public function markRead($notificationId) {
        $stmt = $this->pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ?");
        $stmt->execute([$notificationId]);
    }
}