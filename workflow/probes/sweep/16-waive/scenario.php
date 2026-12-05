<?php

declare(strict_types=1);

/*
 * 16-waive (#409): the operator's waiver of a house rule for the open run. At code, a run that
 * changes a gate:23 step breaks rule:gate-suite. workflow:waive is refused without a terminal and
 * walled in the agent's shell; under a pseudo-terminal it refuses a rule no one configured, then
 * waives gate-suite for the run and logs rule.waived, and the row passes as waived, naming the
 * reason and what the rule found.
 */

use AIC\Workflow\Domain\Probe\CommandStep;
use AIC\Workflow\Domain\Probe\Expect;
use AIC\Workflow\Domain\Probe\GuardStep;
use AIC\Workflow\Domain\Probe\ProbePlan;
use AIC\Workflow\Domain\Probe\ProbeScenario;
use AIC\Workflow\Domain\Probe\ReplaceStep;
use AIC\Workflow\Domain\Probe\RunStep;

$probePlan = new ProbePlan();
$operator = static fn (string $rule, int $exit): CommandStep => new CommandStep(
    ['script', '-qec', 'php bin/aic workflow:waive ' . $rule . ' "the ticket renames a step"', '/dev/null'],
    $exit,
);

return new ProbeScenario([
    ...$probePlan->toCode(),
    $probePlan->label(),
    new ReplaceStep('config/native-site.json', '"name": "home page"', '"name": "the home page"'),
    new RunStep('blocked', [new Expect('rule:gate-suite', 'failed', 'lost or changed the line')]),
    new CommandStep(['php', 'bin/aic', 'workflow:waive', 'gate-suite', 'probe'], 2),
    new GuardStep(
        "the operator's waiver in the agent's shell",
        'shell',
        '{"session_id":"probe","cwd":"{root}","tool_name":"Bash","tool_input":{"command":"php bin/aic workflow:waive gate-suite x"}}',
        2,
        "workflow:waive is the operator's",
    ),
    $operator('no-such-rule', 2),
    $operator('gate-suite', 0),
    new CommandStep(['grep', '-qF', '"type":"rule.waived"', 'var/workflow/events.jsonl']),
    new RunStep('blocked', [new Expect('rule:gate-suite', 'passed', 'waived by the operator (#409): the ticket renames a step')]),
]);
