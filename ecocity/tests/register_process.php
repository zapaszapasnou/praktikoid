<?php

use App\Models\Event;
use App\Models\User;
use App\Services\EventRegistrationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;

// Отдельный процесс для ConcurrencyTest: php tests/register_process.php <user_id> <event_id>
require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $app->make(EventRegistrationService::class)
        ->register(Event::findOrFail($argv[2]), User::findOrFail($argv[1]));
} catch (ValidationException) {
    // ожидаемый отказ: мест не хватило
}
