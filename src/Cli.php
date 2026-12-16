<?php

declare(strict_types=1);

namespace AlFalaq\Cli;

use AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry;
use AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\AlFalaqException;
use AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException;
use AlFalaq\Cli\Commands\CalculateCommand;
use AlFalaq\Cli\Commands\ExplainCommand;
use AlFalaq\Cli\Commands\TimetableCommand;

/**
 * Command dispatcher; machine errors precede human text; no clock or I/O.
 *
 * Profiles and dataset ids are resolved through the shipped registries, so an
 * unknown identity throws instead of being silently substituted. A caller may
 * inject registries that register external profiles or datasets.
 */
final class Cli
{
    /**
     * @param ProfileRegistry $profiles Registry resolving explicit profile ids.
     * @param CalendarRegistry $calendars Registry resolving explicit dataset ids.
     */
    private function __construct(
        private readonly ProfileRegistry $profiles,
        private readonly CalendarRegistry $calendars,
    ) {}

    /**
     * Build the dispatcher with the shipped registries.
     *
     * @return self Ready dispatcher.
     */
    public static function default(): self
    {
        return new self(ProfileRegistry::default(), CalendarRegistry::default());
    }

    /**
     * Inject registries that may carry external profiles or datasets.
     *
     * @param ProfileRegistry $profiles Explicit profile registry.
     * @param CalendarRegistry $calendars Explicit calendar registry.
     * @return self New dispatcher; this instance is unchanged.
     */
    public function with(ProfileRegistry $profiles, CalendarRegistry $calendars): self
    {
        return new self($profiles, $calendars);
    }

    /**
     * Run one named command against a saved bundle.
     *
     * @param string $command One of calculate, timetable or explain.
     * @param string $bundleJson Bundle JSON text.
     * @return RunResult Machine output first, optional human text second.
     */
    public function run(string $command, string $bundleJson): RunResult
    {
        try {
            $bundle = Bundle::fromJson($bundleJson);
            $profile = $this->profiles->get($bundle->profileId);

            foreach ($bundle->datasetIds as $datasetId) {
                $this->calendars->get($datasetId);
            }

            $parameters = $profile->parameters;
            $output = match ($command) {
                'calculate' => (new CalculateCommand())->execute($bundle, $parameters),
                'timetable' => (new TimetableCommand())->execute($bundle, $parameters),
                'explain' => (new ExplainCommand())->execute($bundle, $parameters),
                default => throw new ValidationException(sprintf('Unknown command "%s".', $command)),
            };

            return new RunResult(0, $output, $command === 'explain' ? self::humanSummary($output) : '');
        } catch (\JsonException $e) {
            return new RunResult(4, self::error($e->getMessage()));
        } catch (ValidationException $e) {
            return new RunResult(2, self::error($e->getMessage()));
        } catch (AlFalaqException $e) {
            return new RunResult(3, self::error($e->getMessage()));
        }
    }

    /**
     * Encode one machine-readable error payload.
     *
     * @param string $message Exception message.
     * @return string JSON error object.
     */
    private static function error(string $message): string
    {
        return json_encode(['error' => $message], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Derive the secondary human line from the machine payload without recomputing.
     *
     * @param string $json Machine envelope JSON.
     * @return string Human-readable summary, empty when no metadata is present.
     */
    private static function humanSummary(string $json): string
    {
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            return '';
        }

        $data = $decoded['data'] ?? null;

        if (! is_array($data)) {
            return '';
        }

        $metadata = $data['metadata'] ?? null;

        if (! is_array($metadata) || ! isset($metadata['status']) || ! is_string($metadata['status'])) {
            return '';
        }

        return sprintf('status=%s', $metadata['status']);
    }
}
