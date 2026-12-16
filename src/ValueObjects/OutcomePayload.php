<?php

declare(strict_types=1);

namespace AlFalaq\Cli\ValueObjects;

use AlFalaq\AlFalaq\Prayer\ValueObjects\PrayerCalculationOutcome;
use AlFalaq\AlFalaq\SharedKernel\Contracts\SerializesToSchema;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\SchemaId;

/**
 * Schema-bearing wrapper around one shipped calculation outcome.
 */
final readonly class OutcomePayload implements SerializesToSchema
{
    /**
     * Bind one outcome.
     *
     * @param PrayerCalculationOutcome $outcome Computed schedule plus provenance.
     */
    public function __construct(private readonly PrayerCalculationOutcome $outcome) {}

    /**
     * Frozen single-outcome payload identity.
     *
     * @return SchemaId `alfalaq.prayer.outcome` at `1.0`.
     */
    public function schemaId(): SchemaId
    {
        return new SchemaId('alfalaq.prayer.outcome', '1.0');
    }

    /**
     * The outcome's own wire shape (`result` then `metadata`), untouched.
     *
     * @return array{result: array<string, string>, metadata: array<string, mixed>}
     */
    public function toArray(): array
    {
        return $this->outcome->toArray();
    }
}
