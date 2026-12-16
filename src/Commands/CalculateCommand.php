<?php

declare(strict_types=1);

namespace AlFalaq\Cli\Commands;

use AlFalaq\AlFalaq\AlFalaq;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\SharedKernel\Services\SchemaSerializer;
use AlFalaq\Cli\Bundle;
use AlFalaq\Cli\ValueObjects\OutcomePayload;

/**
 * One-day calculation with a complete reproducibility envelope.
 */
final class CalculateCommand
{
    /**
     * Execute the command; all inputs come from the bundle, never a default.
     *
     * @param Bundle $bundle Validated caller bundle.
     * @param CalculationParameters $parameters Parameters resolved from the explicit profile id.
     * @return string Pretty-printed P1.6 envelope JSON.
     */
    public function execute(Bundle $bundle, CalculationParameters $parameters): string
    {
        $outcome = AlFalaq::default()->prayerTimesWithMetadata(
            $bundle->coordinates,
            $bundle->date,
            $parameters,
            $bundle->context,
        );

        return json_encode(
            SchemaSerializer::default()->wrap(new OutcomePayload($outcome), $bundle->context),
            JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT,
        );
    }
}
