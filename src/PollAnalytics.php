<?php
namespace Src;

use PDO;

class PollAnalytics {
    private $pdo;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }
    public function getPollStats($pollId) {
        $stmt = $this->pdo->prepare("SELECT * FROM poll_stats WHERE id = ?");
        $stmt->execute([$pollId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    public function getUserStats($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM user_activity WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
