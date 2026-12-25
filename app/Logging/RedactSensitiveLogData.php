<?php

namespace App\Logging;

use App\Support\SensitiveLogRedactor;
use Illuminate\Log\Logger;
use Monolog\LogRecord;

class RedactSensitiveLogData
{
    public function __construct(private SensitiveLogRedactor $redactor) {}

    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();

        if (! method_exists($monolog, 'pushProcessor')) {
            return;
        }

        $monolog->pushProcessor(function (LogRecord $record): LogRecord {
            return $record->with(
                message: $this->redactor->redact($record->message),
                context: $this->redactor->redactContext($record->context),
            );
        });
    }
}
