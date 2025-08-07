<?php
namespace Handlers;

use Src\TelegramBot;
use Src\PollManager;
use Src\PollAnalytics;
use Src\PollExporter;
use Src\Database;

class CommandHandler {
    private $bot;
    private $pollManager;
    private $analytics;
    private $exporter;
    private $db;

    public function __construct(TelegramBot $bot, PollManager $pollManager, PollAnalytics $analytics, PollExporter $exporter, Database $db) {
        $this->bot = $bot;
        $this->pollManager = $pollManager;
        $this->analytics = $analytics;
        $this->exporter = $exporter;
        $this->db = $db;
    }

    public function handle($user, $text) {
        if ($text === '/start') {
            $this->bot->sendMessage($user['user_id'], "Добро пожаловать в ОпросМастер! Используйте /newpoll для создания опроса или /help для справки.");
        } elseif ($text === '/help') {
            $this->bot->sendMessage($user['user_id'], "/newpoll — создать опрос\n/my_polls — мои опросы\n/stats — статистика\n/export — экспорт результатов\n/templates — шаблоны опросов");
        } elseif ($text === '/newpoll') {
            $this->pollManager->startPollCreation($user['user_id']);
            $this->bot->sendMessage($user['user_id'], "Введите название опроса:");
        } elseif ($text === '/my_polls') {
            $polls = $this->pollManager->getUserPolls($user['user_id']);
            if ($polls) {
                $msg = "Ваши опросы:\n";
                foreach ($polls as $poll) {
                    $msg .= "{$poll['id']}: {$poll['title']} (" . $poll['status'] . ")\n";
                }
                $this->bot->sendMessage($user['user_id'], $msg);
            } else {
                $this->bot->sendMessage($user['user_id'], "У вас нет созданных опросов.");
            }
        } elseif ($text === '/stats') {
            $stats = $this->analytics->getUserStats($user['user_id']);
            $this->bot->sendMessage($user['user_id'], $stats);
        } elseif ($text === '/export') {
            $polls = $this->pollManager->getUserPolls($user['user_id']);
            if ($polls) {
                $csv = $this->exporter->exportUserPollsToCSV($user['user_id']);
                // В реальном боте отправлять файл через sendDocument
                $this->bot->sendMessage($user['user_id'], "Экспорт готов. (В демо — только текст)\n" . $csv);
            } else {
                $this->bot->sendMessage($user['user_id'], "Нет данных для экспорта.");
            }
        } elseif ($text === '/templates') {
            $templates = $this->pollManager->getTemplates();
            $msg = "Доступные шаблоны:\n";
            foreach ($templates as $tpl) {
                $msg .= "{$tpl['id']}: {$tpl['name']}\n";
            }
            $this->bot->sendMessage($user['user_id'], $msg);
        } else {
            $this->bot->sendMessage($user['user_id'], "Неизвестная команда. Используйте /help.");
        }
    }
}
