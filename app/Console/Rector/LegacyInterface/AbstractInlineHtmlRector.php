<?php

declare(strict_types=1);

namespace App\Console\Rector\LegacyInterface;

use PhpParser\Node;
use PhpParser\Token;
use Rector\PhpParser\Node\FileNode;
use Rector\Rector\AbstractRector;

/**
 * Base for rules that rewrite the inline HTML of a legacy page.
 *
 * php-parser cannot print a changed InlineHTML node with format preservation:
 * it prints the "?>" and "<?php" tags around the new value a second time, and
 * adding or removing statements next to one reprints every PHP block of the
 * file. So these rules leave the AST alone and rewrite the original token
 * text instead: the printer copies unchanged nodes verbatim from those
 * tokens, and the file comes out byte for byte as the rule wrote it.
 *
 * Run them on their own (app/Console/Rector/config/legacy-interface.php): a rule changing
 * the AST of the same file in the same run would print from stale tokens.
 */
abstract class AbstractInlineHtmlRector extends AbstractRector
{
    /**
     * @return array<class-string<Node>>
     */
    final public function getNodeTypes(): array
    {
        return [FileNode::class];
    }

    /**
     * @param  FileNode  $node
     */
    final public function refactor(Node $node): ?Node
    {
        $tokens = $this->getFile()->getOldTokens();
        // php-parser ends the token list with a sentinel ("\0") the printer skips.
        $realTokens = array_slice($tokens, 0, -1);
        if ($realTokens === []) {
            return null;
        }

        // Tokenized again: an earlier rule of this run may have rewritten the tokens.
        $template = InlineHtmlTemplate::fromString(implode('', array_map(
            static fn (Token $token): string => $token->text,
            $realTokens,
        )));
        $original = $template->html();
        $this->refactorTemplate($template);
        if ($template->html() === $original) {
            return null;
        }

        $content = $template->render();
        foreach ($realTokens as $index => $token) {
            $token->text = $index === 0 ? $content : '';
        }

        // Unchanged node: Rector records the change and prints the new tokens.
        return $node;
    }

    /**
     * Rewrites $template->html(); leave it untouched when the page does not
     * have the expected shape, so the page keeps working as it is.
     */
    abstract protected function refactorTemplate(InlineHtmlTemplate $template): void;
}
