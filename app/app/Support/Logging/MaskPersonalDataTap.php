<?php

namespace App\Support\Logging;

use Illuminate\Log\Logger;
use Monolog\Logger as Monolog;

/**
 * `tap` for the `security` log channel (config/logging.php).
 */
final class MaskPersonalDataTap
{
    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();

        if ($monolog instanceof Monolog) {
            $monolog->pushProcessor(new MaskPersonalDataProcessor);
        }
    }
}
