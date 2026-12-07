<?php

declare(strict_types=1);

namespace Exa\Agent;

use Exa\Internal\Wire;
use JsonSerializable;
use stdClass;

/**
 * Parameters for starting an Agent run.
 */
readonly class CreateRun implements JsonSerializable
{
    /**
     * Configure a research, list-building, or enrichment run.
     *
     * @param string $query Research task for the Agent.
     * @param ?string $systemPrompt Instructions for the Agent.
     * @param ?stdClass $input Inputs and exclusions for the run.
     * @param ?stdClass $outputSchema JSON Schema for structured output.
     * @param AgentEffort|string|null $effort Amount of effort allocated to the run.
     * @param ?stdClass $budget Optional cost and duration limits.
     * @param ?string $previousRunId ID of a run to continue from.
     * @param ?stdClass $metadata Application metadata.
     * @param list<stdClass>|null $dataSources Additional data sources.
     * @param ?string $userIdentifier Opaque identifier for the end user.
     * @param list<string> $betas Exa beta tokens.
     */
    public function __construct(
        public string $query,
        public ?string $systemPrompt = null,
        public ?stdClass $input = null,
        public ?stdClass $outputSchema = null,
        public AgentEffort|string|null $effort = null,
        public ?stdClass $budget = null,
        public ?string $previousRunId = null,
        public ?stdClass $metadata = null,
        public ?array $dataSources = null,
        public ?string $userIdentifier = null,
        public array $betas = [],
    ) {}

    /**
     * Convert the specified options to Exa’s wire format.
     */
    public function jsonSerialize(): stdClass
    {
        $values = get_object_vars($this);
        unset($values['betas']);
        $values['effort'] = $this->effort instanceof AgentEffort ? $this->effort->value : $this->effort;
        return Wire::present($values);
    }
}
