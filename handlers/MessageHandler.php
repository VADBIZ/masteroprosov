<?php
namespace Handlers;

use Src\TelegramBot;
use Src\PollManager;
use Src\ValidationHelper;
use Src\Database;

class MessageHandler {
    private $bot;
    private $pollManager;
    private $db;

    public function __construct(TelegramBot $bot, PollManager $pollManager, Database $db) {
        $this->bot = $bot;
        $this->pollManager = $pollManager;
        $this->db = $db;
    }

    public function handle($user, $text) {
        // Пример: поддержка приватных опросов по коду
        if (preg_match('/^\/start poll_(\d+)/', $text, $m)) {
            $pollId = (int)$m[1];
            $poll = $this->pollManager->getPoll($pollId, $user['user_id']);
            if ($poll && $poll['status'] === 'active') {
                $this->pollManager->startPollForUser($pollId, $user['user_id']);
                $this->bot->sendMessage($user['user_id'], "Вы присоединились к опросу: " . $poll['title']);
                $this->pollManager->sendNextQuestion($pollId, $user['user_id']);
            } else {
                $this->bot->sendMessage($user['user_id'], "Опрос не найден или недоступен.");
            }
            return;
        }
        // TODO: поддержка шаблонов, сессий, ответов на вопросы, создание опросов и т.д.
        $this->bot->sendMessage($user['user_id'], "Пожалуйста, используйте команды или ссылку для участия в опросе.");
    }
}
