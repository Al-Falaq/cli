<?php

declare(strict_types=1);

namespace AlFalaq\Cli\Commands;

use AlFalaq\AlFalaq\AlFalaq;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\AlFalaq\SharedKernel\Services\SchemaSerializer;
use AlFalaq\Cli\Bundle;
use AlFalaq\Cli\ValueObjects\OutcomePayload;

/**
 * Monthly timetable: one replayable envelope per calendar day.
 */
final class TimetableCommand
{
    /**
     * Execute the command over the bundle's year and month.
     *
     * @param Bundle $bundle Validated caller bundle.
     * @param CalculationParameters $parameters Parameters resolved from the explicit profile id.
     * @return string Pretty-printed JSON list of single-outcome envelopes.
     */
    public function execute(Bundle $bundle, CalculationParameters $parameters): string
    {
        $outcomes = AlFalaq::default()->monthlyPrayerTimesWithMetadata(
            $bundle->coordinates,
            (int) $bundle->date->toUtcMidnight()->format('Y'),
            (int) $bundle->date->toUtcMidnight()->format('m'),
            $parameters,
            $bundle->context,
        );
        $serializer = SchemaSerializer::default();
        $envelopes = [];

        foreach ($outcomes as $outcome) {
            $envelopes[] = $serializer->wrap(new OutcomePayload($outcome), $bundle->context);
        }

        return json_encode($envelopes, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
    }
}
