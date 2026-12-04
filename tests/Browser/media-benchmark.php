<?php

use App\Services\MediaImageProcessor;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;

require dirname(__DIR__).'/bootstrap.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$out = storage_path('app/phase09');
$processor = app(MediaImageProcessor::class);
$result = ['environment' => 'PHP CLI, native GD, synthetic local inputs; no CDN or R2', 'php' => PHP_VERSION, 'gd' => gd_info(), 'capabilities' => $processor->capabilities(), 'limits' => array_combine(['upload_max_filesize', 'post_max_size', 'memory_limit', 'max_execution_time'], array_map('ini_get', ['upload_max_filesize', 'post_max_size', 'memory_limit', 'max_execution_time'])), 'inputs' => []];
foreach (['source.jpg', 'replacement.png'] as $name) {
    $processed = $processor->process(new UploadedFile($out.'/'.$name, $name, null, null, true));
    foreach ($processed['files'] as &$file) {
        unset($file['content']);
    }
    unset($file);
    $result['inputs'][$name] = $processed;
}
file_put_contents($out.'/optimization.json', json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
echo json_encode(['inputs' => array_keys($result['inputs']), 'capabilities' => $result['capabilities'], 'limits' => $result['limits']], JSON_THROW_ON_ERROR);
