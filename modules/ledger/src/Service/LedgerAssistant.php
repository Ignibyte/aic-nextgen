<?php

declare(strict_types=1);

namespace App\Ledger\Service;

use AIC\Access\Domain\Actor;
use AIC\Component\Domain\GuardFields;
use AIC\Database\Contracts\QueryException;
use AIC\Http\Domain\InputValues;
use AIC\Mcp\Contracts\McpArgumentException;
use AIC\Mcp\Domain\McpProtocolException;
use App\Ledger\Entity\AssistantAnswer;
use App\Ledger\Form\AssistantCalls;
use App\Ledger\Form\AssistantEnvelope;
use App\Ledger\Form\AssistantForm;
use App\Ledger\Form\AssistantResult;
use JsonException;
use LogicException;

use function ctype_digit;

/**
 * The fixture's in-app assistant (#332): what an assistant acting for the
 * signed-in person may call, through the same capability registry as the MCP
 * endpoint, under the ceiling `ledger.split`. A GET shows the tools and a form
 * whose call id is sealed in its envelope; a POST splits the amount, dry when
 * asked, and a resubmitted id answers the first call's result.
 */
final readonly class LedgerAssistant
{
    /**
     * @param AssistantCalls    $assistantCalls    The assistant and its calls.
     * @param AssistantEnvelope $assistantEnvelope The form's sealed call id.
     * @param AssistantForm     $assistantForm     The page's parts.
     * @param AssistantResult   $assistantResult   A post's answer.
     */
    public function __construct(
        private AssistantCalls $assistantCalls,
        private AssistantEnvelope $assistantEnvelope,
        private AssistantForm $assistantForm,
        private AssistantResult $assistantResult,
    ) {
    }

    /**
     * @param InputValues $inputValues The GET's or the POST's values.
     * @param Actor       $actor       The assistant: the person under the ceiling (`AssistantCalls::assistant()`).
     * @param GuardFields $guardFields The visitor's CSRF token and the honeypot, for the form.
     *
     * @throws LogicException       When the page's parts cannot be built.
     * @throws QueryException       When the audit or the lock cannot be read or written.
     * @throws JsonException        When the call id cannot be sealed.
     * @throws McpProtocolException When the tool failed.
     * @throws McpArgumentException When the arguments did not fit.
     *
     * @return AssistantAnswer The page's parts: the tools, the form and, after a POST, the result; 422 when unfit.
     */
    public function answer(InputValues $inputValues, Actor $actor, GuardFields $guardFields): AssistantAnswer
    {
        $tools = $this->assistantCalls->tools($actor);
        $fresh = $this->assistantEnvelope->fresh();

        if ($inputValues->method !== 'POST') {
            return new AssistantAnswer($this->assistantForm->page($guardFields, $tools, $fresh, '100', '3', []), 200);
        }

        $amount = $inputValues->posted('amount');
        $parts = $inputValues->posted('parts');
        $callId = $this->assistantEnvelope->callId($inputValues);

        if (!ctype_digit($amount) || !ctype_digit($parts) || $callId === '') {
            $unfit = $this->assistantResult->unfit();

            return new AssistantAnswer($this->assistantForm->page($guardFields, $tools, $fresh, $amount, $parts, $unfit), 422);
        }

        $capabilityResult = $this->assistantCalls->split($inputValues, $actor, $callId);
        $same = $this->assistantEnvelope->sealed($callId);
        $result = $this->assistantResult->shown($guardFields, $capabilityResult, $same, $amount, $parts);
        $next = $capabilityResult->dryRun
            ? $same
            : $fresh;

        return new AssistantAnswer($this->assistantForm->page($guardFields, $tools, $next, $amount, $parts, $result), 200);
    }
}
