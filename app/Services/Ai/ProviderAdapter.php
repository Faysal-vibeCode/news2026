<?php

namespace App\Services\Ai;

use App\Exceptions\AiOperationException;
use App\Models\AiProvider;

class ProviderAdapter
{
    public function __construct(private readonly AiTransport $transport, private readonly ProviderRegistry $registry) {}

    public function models(AiProvider $provider): array
    {
        $body = $this->transport->send($provider, 'GET', '/models')['body'];
        $items = $body[$provider->provider_key === 'gemini' ? 'models' : 'data'] ?? null;
        if (! is_array($items)) {
            throw new AiOperationException('INVALID MODEL LIST');
        }
        $models = [];
        foreach (array_slice($items, 0, 200) as $item) {
            $id = $item['id'] ?? $item['name'] ?? '';
            $id = $provider->provider_key === 'gemini' ? preg_replace('#^models/#', '', $id) : $id;
            if (is_string($id) && preg_match('#^[A-Za-z0-9][A-Za-z0-9_./:-]{0,119}$#D', $id)) {
                $models[] = $id;
            }
        }

        return array_values(array_unique($models));
    }

    public function generate(AiProvider $provider, string $system, string $input, array $schema, int $limit): array
    {
        $definition = $this->registry->definition($provider->provider_key);
        $model = $provider->model_identifier;
        if (! is_string($model) || ! preg_match('#^[A-Za-z0-9][A-Za-z0-9_./:-]{0,119}$#D', $model) || str_contains($model, '..')) {
            throw new AiOperationException('INVALID MODEL');
        }
        $structured = (bool) ($provider->settings_json['structured_output'] ?? false);
        $path = $definition['path'] ?? '';
        if ($definition['protocol'] === 'messages') {
            $payload = ['model' => $model, 'system' => $system, 'messages' => [['role' => 'user', 'content' => $input]], 'max_tokens' => $limit];
            if ($structured) {
                $payload['output_config'] = ['format' => ['type' => 'json_schema', 'schema' => $schema]];
            }
        } elseif ($definition['protocol'] === 'gemini') {
            if (str_contains($model, '/') || str_contains($model, ':')) {
                throw new AiOperationException('INVALID MODEL');
            }
            $path = '/models/'.$model.':generateContent';
            $payload = ['systemInstruction' => ['parts' => [['text' => $system]]], 'contents' => [['role' => 'user', 'parts' => [['text' => $input]]]], 'generationConfig' => ['maxOutputTokens' => $limit], 'tools' => []];
            if ($structured) {
                $payload['generationConfig'] += ['responseMimeType' => 'application/json', 'responseJsonSchema' => $schema];
            }
        } elseif ($definition['protocol'] === 'chat') {
            $payload = [
                'model' => $model, 'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $input]],
                'max_tokens' => $limit, 'stream' => false,
            ];
            if ($structured) {
                $payload['response_format'] = ['type' => 'json_schema', 'json_schema' => ['name' => 'news_result', 'strict' => true, 'schema' => $schema]];
            }
            if ($provider->provider_key === 'openrouter') {
                $payload['provider'] = ['allow_fallbacks' => false, 'require_parameters' => true];
            }
        } else {
            $payload = ['model' => $model, 'instructions' => $system, 'input' => $input, 'max_output_tokens' => $limit, 'tools' => [], 'tool_choice' => 'none', 'store' => false, 'stream' => false];
            if ($structured && $provider->provider_key === 'perplexity') {
                // Perplexity's wire schema is distinct. Plain JSON remains strictly validated locally.
                throw new AiOperationException('NATIVE STRUCTURED MODE NOT ENABLED FOR THIS ADAPTER');
            }
            if ($structured) {
                $payload['text'] = ['format' => ['type' => 'json_schema', 'name' => 'news_result', 'strict' => true, 'schema' => $schema]];
            }
        }
        $reply = $this->transport->send($provider, 'POST', $path, $payload);
        $body = $reply['body'];
        $text = '';
        $usage = null;
        if ($definition['protocol'] === 'messages') {
            if (($body['stop_reason'] ?? '') !== 'end_turn') {
                throw new AiOperationException(($body['stop_reason'] ?? '') === 'refusal' ? 'PROVIDER REFUSAL' : 'INCOMPLETE RESPONSE');
            }
            foreach ($body['content'] ?? [] as $part) {
                if (($part['type'] ?? '') !== 'text') {
                    throw new AiOperationException('UNSUPPORTED OUTPUT');
                }
                $text .= $part['text'] ?? '';
            }
            $usage = $body['usage'] ?? null;
        } elseif ($definition['protocol'] === 'gemini') {
            $candidate = $body['candidates'][0] ?? [];
            if (($candidate['finishReason'] ?? '') !== 'STOP') {
                throw new AiOperationException(isset($body['promptFeedback']['blockReason']) ? 'PROVIDER REFUSAL' : 'INCOMPLETE RESPONSE');
            }
            foreach ($candidate['content']['parts'] ?? [] as $part) {
                if (isset($part['text']) && empty($part['thought'])) {
                    $text .= $part['text'];
                } elseif (empty($part['thought'])) {
                    throw new AiOperationException('UNSUPPORTED OUTPUT');
                }
            }
            $usage = $body['usageMetadata'] ?? null;
        } elseif ($definition['protocol'] === 'chat') {
            $choice = $body['choices'][0] ?? [];
            $message = $choice['message'] ?? [];
            if (! empty($message['refusal'])) {
                throw new AiOperationException('PROVIDER REFUSAL');
            }
            if (! empty($body['error']) || ($choice['finish_reason'] ?? '') !== 'stop' || ($message['role'] ?? '') !== 'assistant'
                || ! is_string($message['content'] ?? null) || ! empty($message['tool_calls'])) {
                throw new AiOperationException('INCOMPLETE OR UNSUPPORTED RESPONSE');
            }
            $text = $message['content'];
            $usage = $body['usage'] ?? null;
        } else {
            if (($body['status'] ?? '') !== 'completed' || ! empty($body['error'])) {
                throw new AiOperationException('INCOMPLETE RESPONSE');
            }
            foreach ($body['output'] ?? [] as $item) {
                if (($item['type'] ?? '') === 'reasoning') {
                    continue;
                }
                if (($item['type'] ?? '') !== 'message' || ($item['role'] ?? '') !== 'assistant') {
                    throw new AiOperationException('UNSUPPORTED TOOL OUTPUT');
                }
                foreach ($item['content'] ?? [] as $part) {
                    if (($part['type'] ?? '') === 'refusal') {
                        throw new AiOperationException('PROVIDER REFUSAL');
                    }
                    if (($part['type'] ?? '') !== 'output_text') {
                        throw new AiOperationException('UNSUPPORTED OUTPUT');
                    }
                    $text .= $part['text'] ?? '';
                }
            }
            $usage = $body['usage'] ?? null;
        }
        if (! trim($text)) {
            throw new AiOperationException('EMPTY RESPONSE');
        }
        $actualModel = $body['model'] ?? $body['modelVersion'] ?? null;
        if (! is_string($actualModel) || strlen($actualModel) > 120) {
            throw new AiOperationException('MODEL NOT REPORTED');
        }
        // Keep only numeric counters and currency labels, never arbitrary provider payloads.
        $usage = $this->safeUsage($usage);

        return ['text' => $text, 'model' => $actualModel, 'usage' => $usage, 'http_status' => $reply['status'], 'simulated' => $this->transport->testOnly()];
    }

    private function safeUsage(mixed $data, int $depth = 0): ?array
    {
        if (! is_array($data) || $depth > 5) {
            return null;
        }
        $safe = [];
        foreach (array_slice($data, 0, 40, true) as $key => $value) {
            if (! is_string($key) || ! preg_match('/^[a-zA-Z_]{1,64}$/D', $key)) {
                continue;
            }
            if (is_int($value) || is_float($value)) {
                $safe[$key] = $value;
            } elseif (is_array($value)) {
                $safe[$key] = $this->safeUsage($value, $depth + 1);
            } elseif ($key === 'currency' && in_array($value, ['USD', 'EUR', 'GBP'], true)) {
                $safe[$key] = $value;
            }
        }

        return $safe ?: null;
    }
}
