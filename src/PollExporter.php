<?php
namespace Src;

use PDO;

class PollExporter {
    private $pdo;
    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }
    public function exportUserPollsToCSV($userId) {
        $stmt = $this->pdo->prepare("SELECT * FROM poll_stats WHERE creator_id = ?");
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) return '';
        $csv = '';
        $csv .= implode(';', array_keys($rows[0])) . "\n";
        foreach ($rows as $row) {
            $csv .= implode(';', $row) . "\n";
        }
        return $csv;
    }
    public function exportPollToJSON($pollId) {
        $stmt = $this->pdo->prepare("SELECT * FROM poll_stats WHERE id = ?");
        $stmt->execute([$pollId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return json_encode($row, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
}