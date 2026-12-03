<?php

namespace App\Services\Ai\Tools;

use App\Models\User;
use App\Services\Ai\ToolDefinition;

/** One action the assistant can propose (final defense). */
interface AssistantTool
{
    public function name(): string;

    /** What the model is told about the tool. */
    public function definition(): ToolDefinition;

    /**
     * Checks the model's arguments with the website's own rules. Changes NOTHING.
     *
     * @throws ToolRejectedException
     */
    public function prepare(User $user, array $arguments, ToolContext $context): PreparedAction;

    /**
     * Runs the confirmed action, checking everything again first (things change in 10 minutes).
     *
     * @throws ToolRejectedException
     */
    public function execute(User $user, array $arguments): ActionResult;
}
