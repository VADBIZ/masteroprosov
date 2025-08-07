<?php
require_once __DIR__ . '/../vendor/autoload.php';
use Src\Database;
use Src\PollManager;
use Src\PollAnalytics;
use Src\PollExporter;
use Utils\ResponseFormatter;

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

$config = require __DIR__ . '/../config/config.php';
$db = new Database($config['db']);
$pollManager = new PollManager($db->getPdo());
$analytics = new PollAnalytics($db->getPdo());
$exporter = new PollExporter($db->getPdo());

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($method === 'GET' && $action === 'poll') {
        $pollId = (int)($_GET['poll_id'] ?? 0);
        $poll = $pollManager->getPoll($pollId);
        if ($poll) {
            ResponseFormatter::success($poll);
        } else {
            ResponseFormatter::error('Poll not found', 404);
        }
    } elseif ($method === 'GET' && $action === 'results') {
        $pollId = (int)($_GET['poll_id'] ?? 0);
        $stats = $analytics->getPollStats($pollId);
        ResponseFormatter::success($stats);
    } elseif ($method === 'GET' && $action === 'templates') {
        $templates = $pollManager->getTemplates();
        ResponseFormatter::success($templates);
    } elseif ($method === 'GET' && $action === 'export_csv') {
        $pollId = (int)($_GET['poll_id'] ?? 0);
        $csv = $exporter->exportPollToCSV($pollId);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="poll_' . $pollId . '.csv"');
        echo $csv;
        exit;
    } elseif ($method === 'GET' && $action === 'export_json') {
        $pollId = (int)($_GET['poll_id'] ?? 0);
        $json = $exporter->exportPollToJSON($pollId);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="poll_' . $pollId . '.json"');
        echo $json;
        exit;
    } else {
        ResponseFormatter::error('Invalid API request', 400);
    }
} catch (\Throwable $e) {
    ResponseFormatter::error($e->getMessage(), 500);
}