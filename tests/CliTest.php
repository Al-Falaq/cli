<?php

declare(strict_types=1);

namespace AlFalaq\Cli\Tests;

use AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Enums\PolarCircleRule;
use AlFalaq\AlFalaq\Prayer\Services\ProfileRegistry;
use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationProfile;
use AlFalaq\Cli\Cli;
use PHPUnit\Framework\TestCase;

final class CliTest extends TestCase
{
    public function testReplayingABundleIsByteIdenticalForEveryCommand(): void
    {
        $bundle = self::bundle();
        $cli = Cli::default();

        foreach (['calculate', 'timetable', 'explain'] as $command) {
            $first = $cli->run($command, $bundle);
            $second = $cli->run($command, $bundle);

            self::assertSame($first->stdout, $second->stdout);

            if ($command === 'explain') {
                $decoded = self::decode($first->stdout);
                $data = self::asArray($decoded['data']);
                $metadata = self::asArray($data['metadata']);

                self::assertSame('status=complete', $first->human);
                self::assertSame('complete', $metadata['status']);
            } else {
                self::assertSame('', $first->human);
            }
        }
    }

    public function testMachineErrorsUseExitCodeTwo(): void
    {
        $result = Cli::default()->run('calculate', '{"date":"not-a-date"}');

        self::assertSame(2, $result->exitCode);
        self::assertStringStartsWith('{"error":', $result->stdout);
    }

    public function testUnknownCommandIsAValidationFailure(): void
    {
        $result = Cli::default()->run('explode', self::bundle());

        self::assertSame(2, $result->exitCode);
        self::assertStringContainsString('Unknown command', $result->stdout);
    }

    public function testMalformedBundleJsonUsesExitCodeFour(): void
    {
        $result = Cli::default()->run('calculate', '{not json');

        self::assertSame(4, $result->exitCode);
        self::assertStringStartsWith('{"error":', $result->stdout);
    }

    public function testUnknownProfileUsesExitCodeTwoWithoutSubstitution(): void
    {
        $result = Cli::default()->run('calculate', self::bundle(['profile_id' => 'prayer.profile.unknown.v1']));

        self::assertSame(2, $result->exitCode);
        self::assertStringContainsString('Unknown profile id', $result->stdout);
    }

    public function testUnknownDatasetUsesExitCodeTwoWithoutSubstitution(): void
    {
        $result = Cli::default()->run('calculate', self::bundle([
            'dataset_ids' => ['hijri.dataset.unknown.v1'],
        ]));

        self::assertSame(2, $result->exitCode);
        self::assertStringContainsString('Unknown calendar key', $result->stdout);
    }

    public function testCalculationFailureUsesExitCodeThree(): void
    {
        $profile = CalculationProfile::create(
            'prayer.profile.test.no_fallback.v1',
            CalculationMethod::JAKIM->defaultParameters()->withPolarCircleRule(PolarCircleRule::NONE),
            'Test authority',
            'test.source',
            '1',
        );
        $cli = Cli::default()->with(ProfileRegistry::default()->with($profile), CalendarRegistry::default());
        $bundle = self::bundle([
            'coordinates' => [78.0, 15.0],
            'date' => '2025-01-15',
            'profile_id' => $profile->id,
        ]);

        $result = $cli->run('calculate', $bundle);

        self::assertSame(3, $result->exitCode);
        self::assertStringContainsString('Undefined schedule', $result->stdout);
    }

    public function testOutputUsesTheShippedEnvelopeWithResultAndFullMetadata(): void
    {
        $decoded = self::decode(Cli::default()->run('calculate', self::bundle())->stdout);

        self::assertSame('alfalaq.schema-envelope', $decoded['envelope']);
        self::assertSame('1.0', $decoded['envelope_version']);
        self::assertSame('alfalaq.prayer.outcome', $decoded['schema']);
        self::assertSame('1.0', $decoded['schema_version']);
        self::assertSame('Asia/Kuala_Lumpur', self::asArray($decoded['display'])['zone']);
        $data = self::asArray($decoded['data']);
        self::assertArrayHasKey('result', $data);
        self::assertArrayHasKey('metadata', $data);
        self::assertArrayHasKey('sources', self::asArray($data['metadata']));
    }

    public function testNoZoneInBundleOmitsDisplayAndTimetableHasOneEnvelopePerDay(): void
    {
        $bundle = self::bundle();
        $decoded = json_decode($bundle, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        unset($decoded['zone']);
        $withoutZone = json_encode($decoded, JSON_THROW_ON_ERROR);
        $cli = Cli::default();

        $single = self::decode($cli->run('calculate', $withoutZone)->stdout);
        self::assertArrayNotHasKey('display', $single);

        $month = json_decode($cli->run('timetable', $bundle)->stdout, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($month);
        self::assertCount(31, $month);
        foreach ($month as $day) {
            self::assertIsArray($day);
            self::assertSame('alfalaq.prayer.outcome', $day['schema']);
        }
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private static function bundle(array $overrides = []): string
    {
        $raw = file_get_contents(__DIR__ . '/fixtures/bundle.json');
        self::assertIsString($raw);
        $base = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($base);

        /** @var array<string, mixed> $base */
        return json_encode(array_replace($base, $overrides), JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    private static function decode(string $json): array
    {
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /**
     * @param mixed $value Candidate object node.
     * @return array<string, mixed> Narrowed object node.
     */
    private static function asArray(mixed $value): array
    {
        self::assertIsArray($value);

        /** @var array<string, mixed> $value */
        return $value;
    }
}
