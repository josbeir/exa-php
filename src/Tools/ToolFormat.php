<?php

declare(strict_types=1);

namespace Exa\Tools;

/**
 * Controls the JSON shape sent to a model provider.
 */
enum ToolFormat
{
    case Neutral;
    case OpenAIChat;
    case OpenAIResponses;
    case Anthropic;
}
