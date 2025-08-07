<?php
/**
 * МастерОпросов - Класс для управления опросами
 * 
 * @version 2.0
 * @author Вербецкий Александр
 */

defined('POLL_BOT_ACCESS') or die('Access denied');

require_once SRC_PATH . '/Database.php';

namespace Src;

use PDO;

class PollManager {
    private $pdo;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function getPoll($pollId, $userId = null) {
        $stmt = $this->pdo->prepare("SELECT * FROM polls WHERE id = ?");
        $stmt->execute([$pollId]);
        $poll = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$poll) return null;
        // Приватность
        if ($poll['is_private'] && $userId && !$this->isParticipant($pollId, $userId)) {
            return null;
        }
        $poll['questions'] = $this->getQuestions($pollId);
        return $poll;
    }

    public function getQuestions($pollId) {
        $stmt = $this->pdo->prepare("SELECT * FROM questions WHERE poll_id = ? ORDER BY question_order ASC");
        $stmt->execute([$pollId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function startPollForUser($pollId, $userId) {
        // Добавить участника, если не был
        $stmt = $this->pdo->prepare("INSERT IGNORE INTO poll_participants (poll_id, user_id, started_at) VALUES (?, ?, NOW())");
        $stmt->execute([$pollId, $userId]);
    }

    public function isParticipant($pollId, $userId) {
        $stmt = $this->pdo->prepare("SELECT id FROM poll_participants WHERE poll_id = ? AND user_id = ?");
        $stmt->execute([$pollId, $userId]);
        return (bool)$stmt->fetch();
    }

    public function sendNextQuestion($pollId, $userId) {
        // Получить текущий вопрос из user_sessions
        $stmt = $this->pdo->prepare("SELECT current_question_index FROM user_sessions WHERE user_id = ? AND current_poll_id = ?");
        $stmt->execute([$userId, $pollId]);
        $idx = (int)($stmt->fetchColumn() ?? 0);
        $questions = $this->getQuestions($pollId);
        if (!isset($questions[$idx])) {
            // Опрос завершён
            $this->markCompleted($pollId, $userId);
            return false;
        }
        $q = $questions[$idx];
        // TODO: отправить вопрос пользователю через TelegramBot (single/multiple/text)
        // ...
        return true;
    }

    public function markCompleted($pollId, $userId) {
        $stmt = $this->pdo->prepare("UPDATE poll_participants SET completed = 1, completed_at = NOW() WHERE poll_id = ? AND user_id = ?");
        $stmt->execute([$pollId, $userId]);
    }

    // Прочие методы: создание опроса, шаблоны, лимиты, ответы, экспорт, deep-link, ...
    // ...
}