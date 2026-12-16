<?php

declare(strict_types=1);

namespace AlFalaq\Cli;

use AlFalaq\AlFalaq\SharedKernel\Enums\DayRollover;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\LocalDateContext;

/**
 * Complete, replayable input record for one CLI invocation.
 *
 * Every value that can change a result is explicit: coordinates, date, profile
 * id, dataset ids, library version, schema ids and an optional civil context.
 * No field is filled from PHP's default timezone or from a clock.
 */
final readonly class Bundle
{
    /**
     * Bind validated bundle parts; use fromJson().
     *
     * @param Coordinates $coordinates Observer coordinates.
     * @param CivilDate $date Civil date being calculated.
     * @param string $profileId Explicit calculation profile id.
     * @param list<string> $datasetIds Explicit dataset ids.
     * @param string $libraryVersion Library version the bundle was recorded against.
     * @param list<string> $schemaIds Schema ids the bundle was recorded against.
     * @param LocalDateContext|null $context Optional caller civil-time context.
     */
    private function __construct(
        public Coordinates $coordinates,
        public CivilDate $date,
        public string $profileId,
        public array $datasetIds,
        public string $libraryVersion,
        public array $schemaIds,
        public ?LocalDateContext $context,
    ) {}

    /**
     * Parse and validate a saved bundle.
     *
     * @param string $json Bundle JSON text.
     * @return self Validated bundle.
     * @throws ValidationException When a required field is absent or malformed.
     */
    public static function fromJson(string $json): self
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($data)) {
            throw new ValidationException('Bundle must be a JSON object.');
        }

        foreach (['coordinates', 'date', 'profile_id', 'dataset_ids', 'library_version', 'schema_ids'] as $required) {
            if (! array_key_exists($required, $data)) {
                throw new ValidationException(sprintf('Bundle is missing required key "%s".', $required));
            }
        }

        $coordinates = $data['coordinates'];

        if (! is_array($coordinates)) {
            throw new ValidationException('Bundle coordinates must be a [latitude, longitude] array.');
        }

        $date = self::parseDate($data['date']);
        $context = null;

        if (array_key_exists('zone', $data) && $data['zone'] !== null) {
            $zone = self::nonBlankString($data['zone'], 'zone');
            $rollover = DayRollover::MIDNIGHT;

            if (array_key_exists('rollover', $data) && $data['rollover'] !== null) {
                $rolloverValue = self::nonBlankString($data['rollover'], 'rollover');
                $rollover = DayRollover::tryFrom($rolloverValue);

                if ($rollover === null) {
                    throw new ValidationException(sprintf('Invalid bundle rollover "%s".', $rolloverValue));
                }
            }

            $context = LocalDateContext::fromZone($zone, $date, $rollover);
        }

        return new self(
            Coordinates::fromArray($coordinates),
            $date,
            self::nonBlankString($data['profile_id'], 'profile_id'),
            self::stringList($data['dataset_ids'], 'dataset_ids'),
            self::nonBlankString($data['library_version'], 'library_version'),
            self::stringList($data['schema_ids'], 'schema_ids'),
            $context,
        );
    }

    /**
     * Parse a strict ISO civil date without reading the clock.
     *
     * @param mixed $value Candidate date string.
     * @return CivilDate Validated date.
     * @throws ValidationException When the value is not a real YYYY-MM-DD date.
     */
    private static function parseDate(mixed $value): CivilDate
    {
        if (! is_string($value)) {
            throw new ValidationException('Bundle date must be a YYYY-MM-DD string.');
        }

        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
            throw new ValidationException(sprintf('Invalid bundle date "%s": expected YYYY-MM-DD.', $value));
        }

        return CivilDate::fromYmd(
            (int) $parsed->format('Y'),
            (int) $parsed->format('m'),
            (int) $parsed->format('d'),
        );
    }

    /**
     * Require a non-blank string field.
     *
     * @param mixed $value Candidate value.
     * @param string $field Field name for the error message.
     * @return string Non-blank value.
     * @throws ValidationException When the value is blank or not a string.
     */
    private static function nonBlankString(mixed $value, string $field): string
    {
        if (! is_string($value) || trim($value) === '') {
            throw new ValidationException(sprintf('Bundle field "%s" must be a non-blank string.', $field));
        }

        return $value;
    }

    /**
     * Require a JSON list of non-blank strings.
     *
     * @param mixed $value Candidate value.
     * @param string $field Field name for the error message.
     * @return list<string> Validated list.
     * @throws ValidationException When the value is not a list of strings.
     */
    private static function stringList(mixed $value, string $field): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            throw new ValidationException(sprintf('Bundle field "%s" must be a list of strings.', $field));
        }

        $items = [];

        foreach ($value as $item) {
            $items[] = self::nonBlankString($item, $field);
        }

        return $items;
    }
}
