<?php

declare(strict_types=1);

namespace AlFalaq\Cli;

/**
 * Result of one CLI run: machine output first, human text secondary.
 */
final readonly class RunResult
{
    /**
     * Bind one run result.
     *
     * @param int $exitCode Documented process exit code (0, 2, 3 or 4).
     * @param string $stdout Machine-readable stdout payload.
     * @param string $human Optional human-readable text for the process edge.
     */
    public function __construct(
        public int $exitCode,
        public string $stdout,
        public string $human = '',
    ) {}
}
