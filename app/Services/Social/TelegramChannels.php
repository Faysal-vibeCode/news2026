<?php

namespace App\Services\Social;

use App\Models\SocialAccount;

final class TelegramChannels implements SocialProvider
{
    public function __construct(private SocialTransport $http) {}

    public function key(): string
    {
        return 'telegram';
    }

    public function verify(array $credentials, string $destination): array
    {
        if (! preg_match('/^(?:-[0-9]{5,19}|@[A-Za-z][A-Za-z0-9_]{4,31})$/D', $destination)) {
            throw new SocialFailure('invalid_telegram_destination');
        }
        $bot = $this->call($credentials, 'getMe')['body'];
        $chat = $this->call($credentials, 'getChat', ['chat_id' => $destination])['body'];
        $id = (string) ($chat['id'] ?? '');
        $username = (string) ($chat['username'] ?? '');
        if (($bot['is_bot'] ?? false) !== true || ! is_int($bot['id'] ?? null) || ($chat['type'] ?? '') !== 'channel'
            || ! preg_match('/^-[0-9]{5,19}$/D', $id)
            || ($destination !== $id && strcasecmp($destination, '@'.$username) !== 0)) {
            throw new SocialFailure('telegram_channel_mismatch');
        }
        $member = $this->call($credentials, 'getChatMember', ['chat_id' => $id, 'user_id' => $bot['id']])['body'];
        if (($member['user']['id'] ?? null) !== $bot['id'] || ($member['status'] ?? '') !== 'administrator' || ($member['can_post_messages'] ?? false) !== true) {
            throw new SocialFailure('telegram_post_permission_missing');
        }

        return [
            'remote_key' => $id, 'name' => (string) ($chat['title'] ?? $id),
            'credentials' => ['bot_token' => $credentials['bot_token'], 'public_username' => preg_match('/^[A-Za-z][A-Za-z0-9_]{4,31}$/D', $username) ? $username : null],
            'permissions' => ['can_post_messages'], 'expires_at' => null,
        ];
    }

    public function publish(SocialAccount $account, array $payload): array
    {
        if (! preg_match('/^-[0-9]{5,19}$/D', $account->remote_account_key)) {
            throw new SocialFailure('telegram_channel_mismatch');
        }
        $text = trim($payload['text']."\n".$payload['url']);
        $data = ['chat_id' => $account->remote_account_key, 'allow_paid_broadcast' => false];
        if (isset($payload['image_url'])) {
            $data += ['caption' => SocialCaption::withLink($payload), 'photo' => $payload['image_url']];
        } else {
            $data += ['text' => $text];
        }
        $reply = $this->call($account->encrypted_credentials, isset($payload['image_url']) ? 'sendPhoto' : 'sendMessage', $data, true);
        $id = $reply['body']['message_id'] ?? null;
        if (! is_int($id) || $id < 1 || (string) ($reply['body']['chat']['id'] ?? '') !== $account->remote_account_key) {
            throw new SocialFailure('invalid_publication_receipt', $reply['status'], uncertain: true);
        }
        $username = $reply['body']['chat']['username'] ?? '';
        $url = is_string($username) && $username === ($account->encrypted_credentials['public_username'] ?? null)
            && preg_match('/^[A-Za-z][A-Za-z0-9_]{4,31}$/D', $username) ? "https://t.me/$username/$id" : null;

        return ['id' => (string) $id, 'url' => $url, 'status' => $reply['status']];
    }

    private function call(array $credentials, string $method, array $data = [], bool $publishing = false): array
    {
        $token = $credentials['bot_token'] ?? '';
        if (! is_string($token) || ! preg_match('/^[0-9]{4,20}:[A-Za-z0-9_-]{20,100}$/D', $token)) {
            throw new SocialFailure('invalid_telegram_credential');
        }
        $reply = $this->http->request($this->key(), 'POST', '/bot'.$token.'/'.$method, $data, publishing: $publishing);
        if (($reply['body']['ok'] ?? null) !== true || ! is_array($reply['body']['result'] ?? null)) {
            throw new SocialFailure('invalid_telegram_response', $reply['status'], uncertain: $publishing);
        }

        return ['body' => $reply['body']['result'], 'status' => $reply['status']];
    }
}
