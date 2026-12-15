<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$request = Illuminate\Http\Request::create(
    '/media/avatars/1/CFBRorr0vEgAE1OHskXl9MDn96z4OMzz9g6LyY6u.webp',
    'GET'
);

try {
    $response = $kernel->handle($request);
    echo 'status='.$response->getStatusCode()."\n";
    if (method_exists($response, 'exception') && $response->exception) {
        echo 'exception='.$response->exception::class."\n";
        echo 'message='.$response->exception->getMessage()."\n";
        echo $response->exception->getTraceAsString()."\n";
    }
    $content = $response->getContent();
    if (preg_match('/class="exception-message[^"]*"[^>]*>(.*?)<\/span>/s', $content, $m)) {
        echo 'page_msg='.trim(strip_tags($m[1]))."\n";
    }
    if (preg_match('/<div class="text-xl[^"]*">(.*?)<\/div>/s', $content, $m)) {
        echo 'title='.trim(strip_tags($m[1]))."\n";
    }
} catch (Throwable $e) {
    echo 'catch='.$e::class.' '.$e->getMessage()."\n";
    echo $e->getFile().':'.$e->getLine()."\n";
}
