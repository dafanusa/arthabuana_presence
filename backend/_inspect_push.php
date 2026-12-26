<?php

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo 'DEVICE TOKENS: '.App\Models\UserDeviceToken::count().PHP_EOL;
foreach (App\Models\UserDeviceToken::with('user')->get() as $item) {
    echo json_encode([
        'id' => $item->id,
        'user_id' => $item->user_id,
        'username' => $item->user?->username,
        'token_length' => strlen($item->token),
        'token_fingerprint' => substr(hash('sha256', $item->token), 0, 12),
        'last_seen_at' => (string) $item->last_seen_at,
    ]).PHP_EOL;
}
echo 'REGISTRATION TOKENS: '.App\Models\EmployeeRegistrationRequest::whereNotNull('fcm_token')->count().PHP_EOL;
