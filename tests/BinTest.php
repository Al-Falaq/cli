<?php

declare(strict_types=1);

namespace AlFalaq\Cli\Tests;

use PHPUnit\Framework\TestCase;

final class BinTest extends TestCase
{
    public function testBinaryExitsZeroAndEmitsJsonOnStdout(): void
    {
        $result = self::invoke('calculate ' . escapeshellarg(self::bundlePath()));

        self::assertSame(0, $result['exit']);
        self::assertStringStartsWith('{', $result['stdout']);
        self::assertSame('', $result['stderr']);
    }

    public function testBinaryReportsBundleReadFailureWithExitFour(): void
    {
        $result = self::invoke('calculate ' . escapeshellarg('/nonexistent/bundle.json'));

        self::assertSame(4, $result['exit']);
        self::assertStringStartsWith('{"error":', $result['stdout']);
    }

    public function testBinaryReadsBundleFromStdin(): void
    {
        $result = self::invoke('calculate -', (string) file_get_contents(self::bundlePath(), true));

        self::assertSame(0, $result['exit']);
        self::assertStringStartsWith('{', $result['stdout']);
    }

    public function testBinaryRoutesHumanSummaryToStderr(): void
    {
        $result = self::invoke('explain ' . escapeshellarg(self::bundlePath()));

        self::assertSame(0, $result['exit']);
        self::assertStringStartsWith('{', $result['stdout']);
        self::assertStringContainsString('status=complete', $result['stderr']);
    }

    private static function bundlePath(): string
    {
        return __DIR__ . '/fixtures/bundle.json';
    }

    /**
     * @return array{exit: int, stdout: string, stderr: string}
     */
    private static function invoke(string $args, ?string $stdin = null): array
    {
        $command = escapeshellarg(PHP_BINARY) . ' '
            . escapeshellarg(dirname(__DIR__) . '/bin/alfalaq') . ' ' . $args;
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $pipes = [];
        $process = proc_open($command, $descriptors, $pipes);
        self::assertNotFalse($process);

        if ($stdin !== null) {
            fwrite($pipes[0], $stdin);
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);
        self::assertIsString($stdout);
        self::assertIsString($stderr);

        return ['exit' => $exit, 'stdout' => $stdout, 'stderr' => $stderr];
    }
}
