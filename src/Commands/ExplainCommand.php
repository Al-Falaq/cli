<?php

declare(strict_types=1);

namespace AlFalaq\Cli\Commands;

use AlFalaq\AlFalaq\Prayer\ValueObjects\CalculationParameters;
use AlFalaq\Cli\Bundle;

/**
 * Explain command: the same result plus full metadata, never a recomputed status.
 *
 * The machine payload is identical to `calculate`; the dispatcher adds the
 * secondary human summary from that payload without changing any fact.
 */
final class ExplainCommand
{
    /**
     * Execute the command from the same single-day source of truth.
     *
     * @param Bundle $bundle Validated caller bundle.
     * @param CalculationParameters $parameters Parameters resolved from the explicit profile id.
     * @return string Pretty-printed P1.6 envelope JSON.
     */
    public function execute(Bundle $bundle, CalculationParameters $parameters): string
    {
        return (new CalculateCommand())->execute($bundle, $parameters);
    }
}
