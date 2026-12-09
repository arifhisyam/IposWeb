<?php

declare(strict_types=1);

use App\Services\DocumentNumberService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Carbon;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$docType = $argv[1] ?? 'pos_sale';
$count = max(1, (int) ($argv[2] ?? 5));
$barrierTimestamp = (float) ($argv[3] ?? 0);
$fixedIsoDate = $argv[4] ?? null;

$service = $app->make(DocumentNumberService::class);
$targetDate = is_string($fixedIsoDate) && $fixedIsoDate !== ''
    ? Carbon::parse($fixedIsoDate, DocumentNumberService::TIMEZONE)
    : null;

while ($barrierTimestamp > 0 && microtime(true) < $barrierTimestamp) {
    usleep(2000);
}

$numbers = [];
for ($i = 0; $i < $count; $i++) {
    $numbers[] = $service->generate($docType, $targetDate);
}

fwrite(STDOUT, json_encode($numbers, JSON_THROW_ON_ERROR));
