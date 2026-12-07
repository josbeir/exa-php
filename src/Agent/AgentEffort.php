<?php

declare(strict_types=1);

namespace Exa\Agent;

/**
 * Known effort levels for Agent runs.
 */
enum AgentEffort: string
{
    case Minimal = 'minimal';
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Xhigh = 'xhigh';
    case Auto = 'auto';
    case Ultra = 'ultra';
    case Max = 'max';
}
