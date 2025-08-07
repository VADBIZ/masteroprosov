<?php

class PollManager {
    private $db;
    
    public function __construct($database) {
        $this->db = $database->getPDO();
    }
    
    public function createPoll($user_id, $title) {
        $stmt = $this->db->prepare("
            INSERT INTO polls (creator_id, title, created_at, status) 
            VALUES (?, ?, NOW(), 'creating')
        ");
        $stmt->execute([$user_id, $title]);
        return $this->db->lastInsertId();
    }
    
    public function addQuestion($poll_id, $question_text, $question_type, $options = null) {
        // Убираем проверку на максимальное количество вопросов
        $stmt = $this->db->prepare("
            INSERT INTO questions (poll_id, question_text, question_type, options, question_order) 
            VALUES (?, ?, ?, ?, (SELECT COALESCE(MAX(question_order), 0) + 1 FROM questions q WHERE q.poll_id = ?))
        ");
        $stmt->execute([$poll_id, $question_text, $question_type, $options, $poll_id]);
        return $this->db->lastInsertId();
    }
    
    public function finalizePoll($poll_id) {
        $stmt = $this->db->prepare("UPDATE polls SET status = 'active' WHERE id = ?");
        return $stmt->execute([$poll_id]);
    }
    
    public function getPoll($poll_id) {
        $stmt = $this->db->prepare("
            SELECT p.*, u.username as creator_username 
            FROM polls p 
            LEFT JOIN users u ON p.creator_id = u.user_id 
            WHERE p.id = ?
        ");
        $stmt->execute([$poll_id]);
        $poll = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($poll) {
            $stmt = $this->db->prepare("
                SELECT * FROM questions 
                WHERE poll_id = ? 
                ORDER BY question_order
            ");
            $stmt->execute([$poll_id]);
            $poll['questions'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        return $poll;
    }
    
    public function saveResponse($poll_id, $user_id, $question_id, $answer) {
        $stmt = $this->db->prepare("
            INSERT INTO responses (poll_id, user_id, question_id, answer, created_at) 
            VALUES (?, ?, ?, ?, NOW()) 
            ON DUPLICATE KEY UPDATE answer = VALUES(answer), created_at = NOW()
        ");
        return $stmt->execute([$poll_id, $user_id, $question_id, $answer]);
    }
    
    public function getUserSession($user_id) {
        $stmt = $this->db->prepare("SELECT * FROM user_sessions WHERE user_id = ?");
        $stmt->execute([$user_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function updateUserSession($user_id, $state, $data = null) {
        $stmt = $this->db->prepare("
            INSERT INTO user_sessions (user_id, state, data, updated_at) 
            VALUES (?, ?, ?, NOW()) 
            ON DUPLICATE KEY UPDATE state = VALUES(state), data = VALUES(data), updated_at = NOW()
        ");
        return $stmt->execute([$user_id, $state, $data]);
    }
    
    public function generatePollUrl($poll_id) {
        return "https://t.me/your_bot_username?start=poll_" . $poll_id;
    }
}