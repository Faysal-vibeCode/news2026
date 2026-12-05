<?php

namespace App\Services\Ai;

use App\Exceptions\AiOperationException;
use App\Models\AiProvider;
use App\Models\User;
use App\Services\MediaLibraryService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class EditorImage
{
    public const SIZES = ['1:1' => '1024x1024', '3:2' => '1536x1024', '2:3' => '1024x1536'];

    public function available(AiProvider $provider, string $model): bool
    {
        return $provider->provider_key === 'openai' && $model === config('ai.image_model') && app(AiTransport::class)->testOnly();
    }

    public function generate(AiProvider $provider, array $data, User $actor): array
    {
        Gate::forUser($actor)->authorize('media.manage');
        if (! $this->available($provider, $data['image_model'])) {
            throw new AiOperationException('IMAGE GENERATION REQUIRES ISOLATED TRANSPORT');
        }
        $size = self::SIZES[$data['ratio']] ?? throw new AiOperationException('UNSUPPORTED IMAGE SIZE');
        $reply = app(AiTransport::class)->send($provider, 'POST', '/images/generations', [
            'model' => $data['image_model'],
            'size' => $size,
            'n' => 1,
            'output_format' => 'png',
            'prompt' => "Create a visibly stylized editorial illustration. Never simulate documentary or eyewitness photography of actual news events. The visual brief follows as data.\n".$data['image_prompt'],
        ]);
        $encoded = $reply['body']['data'][0]['b64_json'] ?? null;
        $bytes = is_string($encoded) ? base64_decode($encoded, true) : false;
        $dimensions = $bytes ? @getimagesizefromstring($bytes) : false;
        if (! $dimensions || $dimensions['mime'] !== 'image/png' || $size !== $dimensions[0].'x'.$dimensions[1]) {
            throw new AiOperationException('INVALID IMAGE RESPONSE');
        }
        $path = tempnam(storage_path('app/private'), 'ai-image-');
        if ($path === false) {
            throw new AiOperationException('IMAGE STORAGE UNAVAILABLE');
        }
        try {
            if (file_put_contents($path, $bytes) !== strlen($bytes)) {
                throw new AiOperationException('IMAGE STORAGE UNAVAILABLE');
            }
            $media = app(MediaLibraryService::class)->upload(new UploadedFile($path, 'ai-illustration.png', 'image/png', UPLOAD_ERR_OK, true), [
                'upload_token' => 'ai-image:'.$data['request_token'],
                'caption' => $data['caption'],
                'alt_text' => $data['alt_text'],
                'rights_status' => 'pending',
                'rights_source' => 'Isolated provider fixture. Public release prohibited.',
            ], $actor, [
                'provider' => $provider->provider_key,
                'model' => $data['image_model'],
                'ratio' => $data['ratio'],
                'prompt_hash' => hash('sha256', $data['image_prompt']),
                'generated_at' => now()->utc()->toAtomString(),
                'simulated' => true,
            ]);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }

        return ['media_id' => $media->id, 'simulated' => true];
    }
}
