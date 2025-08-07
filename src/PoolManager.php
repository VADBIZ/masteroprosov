<?php
/**
 * МастерОпросов - Класс для управления опросами
 * 
 * @version 2.0
 * @author Вербецкий Александр
 */

defined('POLL_BOT_ACCESS') or die('Access denied');

require_once SRC_PATH . '/Database.php';

class PollManager {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Создать новый опрос
     */
    public function createPoll($userId, $title, $description = '') {
        $data = [
            'creator_id' => $userId,
            'title' => $this->sanitizeText($title, MAX_POLL_TITLE_LENGTH),
            'description' => $this->sanitizeText($description, 1000),
            'status' => 'creating',
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->db->insert('polls', $data);
    }
    
    /**
     * Добавить вопрос к опросу
     */
    public function addQuestion($pollId, $questionText, $questionType, $options = null, $required = true) {
        // Валидация типа вопроса
        $allowedTypes = ['text', 'single', 'multiple'];
        if (!in_array($questionType, $allowedTypes)) {
            throw new InvalidArgumentException('Invalid question type');
        }
        
        // Получить следующий порядковый номер
        $maxOrder = $this->db->fetchValue(
            "SELECT COALESCE(MAX(question_order), 0) FROM questions WHERE poll_id = ?",
            [$pollId]
        );
        
        $data = [
            'poll_id' => $pollId,
            'question_text' => $this->sanitizeText($questionText, MAX_QUESTION_LENGTH),
            'question_type' => $questionType,
            'options' => $options ? json_encode($options, JSON_UNESCAPED_UNICODE) : null,
            'question_order' => $maxOrder + 1,
            'required' => $required ? 1 : 0,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->db->insert('questions', $data);
    }
    
    /**
     * Завершить создание опроса
     */
    public function finalizePoll($pollId, $creatorId) {
        // Проверить, что пользователь - создатель опроса
        $poll = $this->db->fetchRow(
            "SELECT creator_id FROM polls WHERE id = ?",
            [$pollId]
        );
        
        if (!$poll || $poll['creator_id'] != $creatorId) {
            throw new Exception('Access denied');
        }
        
        // Проверить, что есть хотя бы один вопрос
        $questionsCount = $this->getQuestionsCount($pollId);
        if ($questionsCount == 0) {
            throw new Exception('Poll must have at least one question');
        }
        
        return $this->db->update(
            'polls',
            ['status' => 'active', 'updated_at' => date('Y-m-d H:i:s')],
            'id = ?',
            [$pollId]
        );
    }
    
    /**
     * Получить опрос со всеми вопросами
     */
    public function getPoll($pollId) {
        $poll = $this->db->fetchRow(
            "SELECT p.*, u.username, u.first_name, u.last_name 
             FROM polls p 
             LEFT JOIN users u ON p.creator_id = u.user_id 
             WHERE p.id = ?",
            [$pollId]
        );
        
        if (!$poll) {
            return null;
        }
        
        // Получить вопросы
        $questions = $this->db->fetchAll(
            "SELECT * FROM questions WHERE poll_id = ? ORDER BY question_order",
            [$pollId]
        );
        
        // Декодировать опции для вопросов с вариантами ответов
        foreach ($questions as &$question) {
            if ($question['options']) {
                $question['options_array'] = json_decode($question['options'], true);
            }
        }
        
        $poll['questions'] = $questions;
        return $poll;
    }
    
    /**
     * Получить конкретный вопрос
     */
    public function getQuestion($questionId) {
        $question = $this->db->fetchRow(
            "SELECT q.*, p.creator_id FROM questions q 
             JOIN polls p ON q.poll_id = p.id 
             WHERE q.id = ?",
            [$questionId]
        );
        
        if ($question && $question['options']) {
            $question['options_array'] = json_decode($question['options'], true);
        }
        
        return $question;
    }
    
    /**
     * Сохранить ответ пользователя
     */
    public function saveResponse($pollId, $userId, $questionId, $answer) {
        // Проверить, что опрос активен
        $poll = $this->db->fetchRow(
            "SELECT status FROM polls WHERE id = ?",
            [$pollId]
        );
        
        if (!$poll || $poll['status'] !== 'active') {
            throw new Exception('Poll is not active');
        }
        
        // Валидация ответа
        $question = $this->getQuestion($questionId);
        if (!$question) {
            throw new Exception('Question not found');
        }
        
        $validatedAnswer = $this->validateAnswer($question, $answer);
        
        // Сохранить или обновить ответ
        $existingResponse = $this->db->fetchRow(
            "SELECT id FROM responses WHERE user_id = ? AND question_id = ?",
            [$userId, $questionId]
        );
        
        if ($existingResponse) {
            $this->db->update(
                'responses',
                ['answer' => $validatedAnswer, 'updated_at' => date('Y-m-d H:i:s')],
                'id = ?',
                [$existingResponse['id']]
            );
        } else {
            $this->db->insert('responses', [
                'poll_id' => $pollId,
                'user_id' => $userId,
                'question_id' => $questionId,
                'answer' => $validatedAnswer,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }
        
        // Обновить участие пользователя
        $this->updateParticipation($pollId, $userId);
        
        return true;
    }
    
    /**
     * Получить ответ пользователя на вопрос
     */
    public function getUserAnswer($userId, $questionId) {
        $response = $this->db->fetchRow(
            "SELECT answer FROM responses WHERE user_id = ? AND question_id = ?",
            [$userId, $questionId]
        );
        
        return $response ? $response['answer'] : null;
    }
    
    /**
     * Отметить опрос как завершенный пользователем
     */
    public function markPollCompleted($userId, $pollId) {
        return $this->db->query(
            "INSERT INTO poll_participants (poll_id, user_id, completed, completed_at) 
             VALUES (?, ?, 1, NOW()) 
             ON DUPLICATE KEY UPDATE completed = 1, completed_at = NOW()",
            [$pollId, $userId]
        );
    }
    
    /**
     * Получить опросы пользователя
     */
    public function getUserPolls($userId, $limit = 10, $offset = 0) {
        return $this->db->fetchAll(
            "SELECT p.*, 
                    COUNT(DISTINCT pp.user_id) as participants,
                    COUNT(DISTINCT q.id) as questions_count
             FROM polls p
             LEFT JOIN poll_participants pp ON p.id = pp.poll_id AND pp.completed = 1
             LEFT JOIN questions q ON p.id = q.poll_id
             WHERE p.creator_id = ?
             GROUP BY p.id
             ORDER BY p.created_at DESC
             LIMIT ? OFFSET ?",
            [$userId, $limit, $offset]
        );
    }
    
    /**
     * Получить количество вопросов в опросе
     */
    public function getQuestionsCount($pollId) {
        return (int)$this->db->fetchValue(
            "SELECT COUNT(*) FROM questions WHERE poll_id = ?",
            [$pollId]
        );
    }
    
    /**
     * Получить количество участников опроса
     */
    public function getPollParticipantsCount($pollId) {
        return (int)$this->db->fetchValue(
            "SELECT COUNT(DISTINCT user_id) FROM poll_participants 
             WHERE poll_id = ? AND completed = 1",
            [$pollId]
        );
    }
    
    /**
     * Удалить опрос
     */
    public function deletePoll($pollId, $userId) {
        // Проверить права доступа
        $poll = $this->db->fetchRow(
            "SELECT creator_id FROM polls WHERE id = ?",
            [$pollId]
        );
        
        if (!$poll || ($poll['creator_id'] != $userId && $userId != ADMIN_USER_ID)) {
            throw new Exception('Access denied');
        }
        
        // Удалить опрос (каскадное удаление очистит связанные таблицы)
        return $this->db->delete('polls', 'id = ?', [$pollId]);
    }
    
    /**
     * Дублировать опрос
     */
    public function duplicatePoll($pollId, $userId, $newTitle = null) {
        $originalPoll = $this->getPoll($pollId);
        if (!$originalPoll) {
            throw new Exception('Poll not found');
        }
        
        $title = $newTitle ?: ($originalPoll['title'] . ' (копия)');
        
        try {
            $this->db->getPDO()->beginTransaction();
            
            // Создать новый опрос
            $newPollId = $this->createPoll($userId, $title, $originalPoll['description']);
            
            // Скопировать вопросы
            foreach ($originalPoll['questions'] as $question) {
                $options = $question['options_array'] ?? null;
                $this->addQuestion(
                    $newPollId,
                    $question['question_text'],
                    $question['question_type'],
                    $options,
                    (bool)$question['required']
                );
            }
            
            $this->db->getPDO()->commit();
            return $newPollId;
            
        } catch (Exception $e) {
            $this->db->getPDO()->rollback();
            throw $e;
        }
    }
    
    /**
     * Сгенерировать ссылку на опрос
     */
    public function generatePollUrl($pollId) {
        return "https://t.me/" . BOT_USERNAME . "?start=poll_{$pollId}";
    }
    
    /**
     * Работа с сессиями пользователей
     */
    public function getUserSession($userId) {
        return $this->db->fetchRow(
            "SELECT * FROM user_sessions WHERE user_id = ?",
            [$userId]
        );
    }
    
    public function updateUserSession($userId, $state, $data = null) {
        $sessionData = [
            'user_id' => $userId,
            'state' => $state,
            'data' => $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $existing = $this->getUserSession($userId);
        
        if ($existing) {
            unset($sessionData['user_id']);
            $this->db->update('user_sessions', $sessionData, 'user_id = ?', [$userId]);
        } else {
            $this->db->insert('user_sessions', $sessionData);
        }
        
        return true;
    }
    
    public function clearUserSession($userId) {
        return $this->db->delete('user_sessions', 'user_id = ?', [$userId]);
    }
    
    /**
     * Сохранить пользователя
     */
    public function saveUser($userId, $userData) {
        $data = [
            'user_id' => $userId,
            'username' => $userData['username'] ?? null,
            'first_name' => $userData['first_name'] ?? null,
            'last_name' => $userData['last_name'] ?? null,
            'language_code' => $userData['language_code'] ?? null,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $existing = $this->db->fetchRow(
            "SELECT user_id FROM users WHERE user_id = ?",
            [$userId]
        );
        
        if ($existing) {
            unset($data['user_id'], $data['created_at']);
            $data['updated_at'] = date('Y-m-d H:i:s');
            $this->db->update('users', $data, 'user_id = ?', [$userId]);
        } else {
            $this->db->insert('users', $data);
        }
    }
    
    /**
     * Получить информацию о пользователе
     */
    public function getUser($userId) {
        return $this->db->fetchRow(
            "SELECT * FROM users WHERE user_id = ?",
            [$userId]
        );
    }
    
    /**
     * Получить активные опросы
     */
    public function getActivePolls($limit = 20) {
        return $this->db->fetchAll(
            "SELECT p.*, u.first_name, u.username,
                    COUNT(DISTINCT pp.user_id) as participants
             FROM polls p
             JOIN users u ON p.creator_id = u.user_id
             LEFT JOIN poll_participants pp ON p.id = pp.poll_id AND pp.completed = 1
             WHERE p.status = 'active'
             GROUP BY p.id
             ORDER BY p.created_at DESC
             LIMIT ?",
            [$limit]
        );
    }
    
    /**
     * Поиск опросов
     */
    public function searchPolls($query, $limit = 10) {
        $searchTerm = '%' . $query . '%';
        
        return $this->db->fetchAll(
            "SELECT p.*, u.first_name, u.username
             FROM polls p
             JOIN users u ON p.creator_id = u.user_id
             WHERE p.status = 'active' 
             AND (p.title LIKE ? OR p.description LIKE ?)
             ORDER BY p.created_at DESC
             LIMIT ?",
            [$searchTerm, $searchTerm, $limit]
        );
    }
    
    /**
     * Приватные методы
     */
    
    /**
     * Очистка текста
     */
    private function sanitizeText($text, $maxLength = null) {
        $text = trim($text);
        if ($maxLength && strlen($text) > $maxLength) {
            $text = mb_substr($text, 0, $maxLength, 'UTF-8');
        }
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Валидация ответа
     */
    private function validateAnswer($question, $answer) {
        switch ($question['question_type']) {
            case 'text':
                return $this->sanitizeText($answer, 1000);
                
            case 'single':
                $index = (int)$answer;
                $options = json_decode($question['options'], true);
                if (!isset($options[$index])) {
                    throw new InvalidArgumentException('Invalid answer option');
                }
                return (string)$index;
                
            case 'multiple':
                if (is_string($answer)) {
                    $answer = json_decode($answer, true);
                }
                if (!is_array($answer)) {
                    throw new InvalidArgumentException('Multiple choice answer must be array');
                }
                
                $options = json_decode($question['options'], true);
                foreach ($answer as $index) {
                    if (!isset($options[(int)$index])) {
                        throw new InvalidArgumentException('Invalid answer option');
                    }
                }
                
                return json_encode(array_map('intval', $answer));
                
            default:
                throw new InvalidArgumentException('Unknown question type');
        }
    }
    
    /**
     * Обновить участие пользователя в опросе
     */
    private function updateParticipation($pollId, $userId) {
        $this->db->query(
            "INSERT INTO poll_participants (poll_id, user_id, started_at) 
             VALUES (?, ?, NOW()) 
             ON DUPLICATE KEY UPDATE started_at = started_at",
            [$pollId, $userId]
        );
    }
    
    /**
     * Получить статистику опросов
     */
    public function getGeneralStats() {
        return [
            'total_polls' => $this->db->fetchValue("SELECT COUNT(*) FROM polls"),
            'active_polls' => $this->db->fetchValue("SELECT COUNT(*) FROM polls WHERE status = 'active'"),
            'total_users' => $this->db->fetchValue("SELECT COUNT(*) FROM users"),
            'total_responses' => $this->db->fetchValue("SELECT COUNT(*) FROM responses"),
            'polls_today' => $this->db->fetchValue(
                "SELECT COUNT(*) FROM polls WHERE DATE(created_at) = CURDATE()"
            ),
            'responses_today' => $this->db->fetchValue(
                "SELECT COUNT(*) FROM responses WHERE DATE(created_at) = CURDATE()"
            )
        ];
    }
}