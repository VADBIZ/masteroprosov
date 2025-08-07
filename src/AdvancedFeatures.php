<?php
/**
 * МастерОпросов - Расширенные возможности
 * @version 2.0
 * @author Вербецкий Александр
 */

namespace Src;

use PDO;

class AdvancedFeatures {
    private $pdo;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }
    public function checkAccessCode($pollId, $code) {
        $stmt = $this->pdo->prepare("SELECT access_code FROM polls WHERE id = ?");
        $stmt->execute([$pollId]);
        $poll = $stmt->fetch(PDO::FETCH_ASSOC);
        return $poll && $poll['access_code'] === $code;
    }
    public function isPollActive($pollId) {
        $stmt = $this->pdo->prepare("SELECT status, end_date FROM polls WHERE id = ?");
        $stmt->execute([$pollId]);
        $poll = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$poll) return false;
        if ($poll['status'] !== 'active') return false;
        if ($poll['end_date'] && strtotime($poll['end_date']) < time()) return false;
        return true;
    }
    public function getTemplates() {
        $stmt = $this->pdo->query("SELECT * FROM poll_templates WHERE is_public = 1");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}