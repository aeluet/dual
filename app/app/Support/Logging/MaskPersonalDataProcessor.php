<?php

namespace App\Support\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

final class MaskPersonalDataProcessor implements ProcessorInterface
{
    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: MaskPersonalData::string($record->message),
            context: MaskPersonalData::array($record->context),
            extra: MaskPersonalData::array($record->extra),
        );
    }
}
