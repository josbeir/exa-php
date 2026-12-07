<?php

declare(strict_types=1);

namespace Exa\Development\Mago\Linter;

use Mago\Sdk\Linter\LintContext;
use Mago\Sdk\Linter\Rule;
use Mago\Sdk\Linter\RuleDefinition;
use Mago\Sdk\Reporting\Issue;
use Mago\Sdk\Reporting\Level;
use Mago\Sdk\Syntax\NodeKind;
use Mago\Sdk\Syntax\TriviaKind;
use Override;

/**
 * Check the layout of PHPDoc in each source file once.
 */
final class MultilineDocblockRule implements Rule
{
    /**
     * Register a file-level rule so type annotations inside methods are checked too.
     */
    #[Override]
    public function getDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            code: 'exa/multiline-docblock',
            name: 'Multiline PHPDoc',
            description: 'Requires the opening and closing PHPDoc delimiters on separate lines.',
            defaultLevel: Level::Warning,
            defaultEnabled: true,
            targets: [NodeKind::Program],
        );
    }

    /**
     * Report docblocks whose first or last line also contains content.
     *
     * @param LintContext $context Source file and diagnostic reporter for the program node.
     */
    #[Override]
    public function lint(LintContext $context): void
    {
        foreach ($context->file->getTrivia() as $comment) {
            $context->cancellation->throwIfCancelled();
            if ($comment->kind !== TriviaKind::DocBlockComment) {
                continue;
            }

            if (preg_match('/\A\/\*\*\h*\R.*\R\h*\*\/\z/s', $context->file->getText($comment->span)) !== 1) {
                $context->report(Issue::new('Put PHPDoc delimiters on their own lines.', $comment->span));
            }
        }
    }
}
