<?php

namespace App\Services;

use App\Exceptions\MediaStorageException;
use Aws\CommandInterface;
use Aws\Middleware;
use Illuminate\Filesystem\FilesystemManager;

class R2FilesystemFactory
{
    public function make(array $config): mixed
    {
        foreach (['key', 'secret', 'bucket', 'endpoint'] as $field) {
            if (! is_string($config[$field] ?? null) || trim($config[$field]) === '') {
                throw new MediaStorageException('NOT CONFIGURED');
            }
        }
        $disk = app(FilesystemManager::class)->createS3Driver($config);
        // Flysystem normally supplies ACL=private. R2 uses bucket access boundaries instead.
        $disk->getClient()->getHandlerList()->appendInit(Middleware::mapCommand(function (CommandInterface $command): CommandInterface {
            unset($command['ACL']);

            return $command;
        }), 'r2-without-acl');

        return $disk;
    }
}
