<?php
session_start();
require_once __DIR__ . '/../vendor/autoload.php';
$config = require __DIR__ . '/../config/config.php';
use Src\Database;
use Src\PollManager;
use Src\PollAnalytics;
use Src\PollExporter;

// Простейшая авторизация (заменить на реальную)
if (!isset($_SESSION['admin'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['password'] === 'admin') {
        $_SESSION['admin'] = true;
        header('Location: admin.php');
        exit;
    }
    echo '<form method="post"><input type="password" name="password" placeholder="Пароль"><button type="submit">Войти</button></form>';
    exit;
}

$db = new Database($config['db']);
$pollManager = new PollManager($db->getPdo());
$analytics = new PollAnalytics($db->getPdo());
$exporter = new PollExporter($db->getPdo());

$action = $_GET['action'] ?? '';
$pollId = (int)($_GET['poll_id'] ?? 0);

if ($action === 'results' && $pollId) {
    $stats = $analytics->getPollStats($pollId);
    require __DIR__ . '/../templates/poll_results.php';
    exit;
}
if ($action === 'export_csv' && $pollId) {
    $csv = $exporter->exportPollToCSV($pollId);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="poll_' . $pollId . '.csv"');
    echo $csv;
    exit;
}
if ($action === 'export_json' && $pollId) {
    $json = $exporter->exportPollToJSON($pollId);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="poll_' . $pollId . '.json"');
    echo $json;
    exit;
}

$polls = $pollManager->getAllPolls();
require __DIR__ . '/../templates/admin_dashboard.php';