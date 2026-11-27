<?php

use App\Support\Logging\MaskPersonalDataProcessor;
use Illuminate\Support\Facades\Log;

/*
| B4 · ADR-0017: personal data (DNI, e-mails) are masked in the default log channel too,
| not only in `security`.
*/

it('masks personal data in the default and file channels', function (string $channel) {
    $processors = Log::channel($channel)->getLogger()->getProcessors();

    expect(collect($processors)->contains(fn ($p) => $p instanceof MaskPersonalDataProcessor))->toBeTrue();
})->with(['stack', 'single', 'daily', 'stderr', 'syslog', 'errorlog', 'security']);

it('masks personal data in the configured default channel', function () {
    $processors = Log::channel(config('logging.default'))->getLogger()->getProcessors();

    expect(collect($processors)->contains(fn ($p) => $p instanceof MaskPersonalDataProcessor))->toBeTrue();
});
