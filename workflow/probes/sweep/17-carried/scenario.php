<?php

declare(strict_types=1);

/*
 * 17-carried (#407): a run the operator restarts on the same ticket continues the earlier run's
 * made files. At code a make writes two ledger rows; the operator archives the run unfinished
 * with workflow:reset and the work stays in the tree; the ticket's next run plans on the same
 * spec, and at code the made row passes, counting the two rows from the archived run.
 */

use AIC\Workflow\Domain\Probe\CommandStep;
use AIC\Workflow\Domain\Probe\Expect;
use AIC\Workflow\Domain\Probe\LookStep;
use AIC\Workflow\Domain\Probe\ProbeScenario;
use AIC\Workflow\Domain\Probe\RunStep;
use AIC\Workflow\Domain\Probe\WriteStep;

$plan = static fn (): array => [
    new RunStep('blocked', ticket: 1),
    new WriteStep('var/workflow/spec-1.md', 'spec.md.fixture'),
    new LookStep(),
    new RunStep('advanced'),
];

return new ProbeScenario([
    ...$plan(),
    new CommandStep(['php', 'bin/aic', 'make', 'poller', 'site', 'Ticker']),
    new RunStep('blocked', [new Expect('made', 'passed', "this run's 2 made file(s)")]),
    new CommandStep(['script', '-qec', 'php bin/aic workflow:reset', '/dev/null']),
    ...$plan(),
    new RunStep('blocked', [
        new Expect('made', 'passed', "this run's 0 made file(s), and 2 from earlier runs on the ticket archived unfinished"),
    ]),
]);
