<?php

declare(strict_types=1);

namespace App\Ledger\Form;

use AIC\Access\Domain\Actor;
use AIC\Database\Contracts\QueryException;
use AIC\Http\Domain\InputValues;
use AIC\Mcp\Application\Capabilities;
use AIC\Mcp\Contracts\McpArgumentException;
use AIC\Mcp\Domain\CapabilityCall;
use AIC\Mcp\Domain\CapabilityResult;
use AIC\Mcp\Domain\McpProtocolException;
use AIC\Mcp\Domain\McpToolInfo;
use App\Generated\LedgerMcp;

use function json_encode;

/**
 * The assistant's calls (#332): the signed-in person under the ceiling
 * `ledger.split`, named `ledger-assistant` for the audit, the tools that
 * leaves it, and the posted split through the capability registry.
 */
final readonly class AssistantCalls
{
    /**
     * The most the assistant may do, whatever the person holds.
     */
    public const array CEILING = ['ledger.split'];

    /**
     * The assistant's name, as the audit records it.
     */
    public const string CLIENT = 'ledger-assistant';

    /**
     * @param Capabilities $capabilities The registry.
     * @param LedgerMcp    $ledgerMcp    The ledger's catalog.
     */
    public function __construct(
        private Capabilities $capabilities,
        private LedgerMcp $ledgerMcp,
    ) {
    }

    /**
     * @param Actor $actor The signed-in person.
     *
     * @return Actor The assistant: the person, under the ceiling.
     */
    public function assistant(Actor $actor): Actor
    {
        return $actor->within(self::CEILING, self::CLIENT);
    }

    /**
     * @param Actor $actor The assistant.
     *
     * @return list<McpToolInfo> The tools it may call.
     */
    public function tools(Actor $actor): array
    {
        return $this->capabilities->visible($this->ledgerMcp->catalog(), $actor);
    }

    /**
     * @param InputValues $inputValues The POST's values, its amount and parts whole numbers.
     * @param Actor       $actor       The assistant.
     * @param string      $callId      The call id the form carried.
     *
     * @throws QueryException       When the audit or the lock fails.
     * @throws McpProtocolException When the tool failed.
     * @throws McpArgumentException When the arguments did not fit.
     *
     * @return CapabilityResult What the call answered, dry when the box was ticked.
     */
    public function split(InputValues $inputValues, Actor $actor, string $callId): CapabilityResult
    {
        $arguments = (string) json_encode([
            'amount' => (int) $inputValues->posted('amount'),
            'parts' => (int) $inputValues->posted('parts'),
        ]);
        $capabilityCall = new CapabilityCall('ledger.split', $arguments, $callId, $inputValues->posted('dry') !== '');

        return $this->capabilities->call($this->ledgerMcp->catalog(), $capabilityCall, $actor);
    }
}
