<?php

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::query()->where('role', 'platform_owner')->first()
    ?? App\Models\User::query()->whereNotNull('avatar_path')->first()
    ?? App\Models\User::query()->first();

if (! $user) {
    echo "no user\n";
    exit(1);
}

$path = (string) ($user->avatar_path ?? '');
$disk = Illuminate\Support\Facades\Storage::disk('public');

echo 'user_id='.$user->id."\n";
echo 'avatar_path='.($path !== '' ? $path : 'NULL')."\n";
echo 'avatarUrl='.($user->avatarUrl() ?? 'NULL')."\n";
echo 'app_url='.config('app.url')."\n";
echo 'exists='.($path !== '' && $disk->exists($path) ? 'yes' : 'no')."\n";
echo 'disk_root='.$disk->path('')."\n";
if ($path !== '') {
    echo 'full='.$disk->path($path)."\n";
    echo 'is_file='.(is_file($disk->path($path)) ? 'yes' : 'no')."\n";
}

$avatars = $disk->allFiles('avatars');
echo 'avatars_count='.count($avatars)."\n";
foreach (array_slice($avatars, 0, 10) as $f) {
    echo ' - '.$f."\n";
}
