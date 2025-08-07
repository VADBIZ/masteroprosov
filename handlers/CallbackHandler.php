<?php
namespace Handlers;

use Src\TelegramBot;
use Src\PollManager;
use Src\Database;

class CallbackHandler {
    private $bot;
    private $pollManager;
    private $db;

    public function __construct(TelegramBot $bot, PollManager $pollManager, Database $db) {
        $this->bot = $bot;
        $this->pollManager = $pollManager;
        $this->db = $db;
    }

    public function handle($callbackQuery) {
        $data = $callbackQuery['data'];
        $userId = $callbackQuery['from']['id'];
        if (preg_match('/^vote:(\d+):(\d+)$/', $data, $m)) {
            $pollId = (int)$m[1];
            $optionId = (int)$m[2];
            $result = $this->pollManager->vote($pollId, $optionId, $userId);
            if ($result['success']) {
                $this->bot->answerCallbackQuery($callbackQuery['id'], "Ваш голос учтён!");
                $this->pollManager->sendNextQuestion($pollId, $userId);
            } else {
                $this->bot->answerCallbackQuery($callbackQuery['id'], $result['message'] ?? "Ошибка голосования");
            }
            return;
        }
        // TODO: поддержка других callback-операций (например, переход по вопросам, подтверждение, приватные коды)
        $this->bot->answerCallbackQuery($callbackQuery['id'], "Неизвестное действие.");
    }
}
