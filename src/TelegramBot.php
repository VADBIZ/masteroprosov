<?php
namespace Src;

class TelegramBot {
    private $token;
    private $apiUrl;

    public function __construct(string $token) {
        $this->token = $token;
        $this->apiUrl = "https://api.telegram.org/bot{$token}/";
    }

    public function sendMessage($chatId, $text, $replyMarkup = null, $parseMode = 'HTML') {
        $data = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => $parseMode
        ];
        if ($replyMarkup) $data['reply_markup'] = json_encode($replyMarkup);
        return $this->request('sendMessage', $data);
    }

    public function editMessage($chatId, $messageId, $text, $replyMarkup = null, $parseMode = 'HTML') {
        $data = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
            'parse_mode' => $parseMode
        ];
        if ($replyMarkup) $data['reply_markup'] = json_encode($replyMarkup);
        return $this->request('editMessageText', $data);
    }

    public function answerCallbackQuery($callbackQueryId, $text = '', $showAlert = false) {
        return $this->request('answerCallbackQuery', [
            'callback_query_id' => $callbackQueryId,
            'text' => $text,
            'show_alert' => $showAlert
        ]);
    }

    public function setWebhook($url) {
        return $this->request('setWebhook', ['url' => $url]);
    }

    public function getUserProfilePhotos($userId) {
        return $this->request('getUserProfilePhotos', ['user_id' => $userId]);
    }

    public function generateDeepLink($payload) {
        return "https://t.me/" . $this->getBotUsername() . "?start=" . urlencode($payload);
    }

    public function getBotUsername() {
        static $username = null;
        if ($username === null) {
            $me = $this->request('getMe', []);
            $username = $me['result']['username'] ?? '';
        }
        return $username;
    }

    private function request($method, $data) {
        $ch = curl_init($this->apiUrl . $method);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        $result = curl_exec($ch);
        if ($result === false) {
            throw new \RuntimeException('Telegram API error: ' . curl_error($ch));
        }
        curl_close($ch);
        $json = json_decode($result, true);
        if (!$json['ok']) {
            throw new \RuntimeException('Telegram API error: ' . $json['description']);
        }
        return $json;
    }
}