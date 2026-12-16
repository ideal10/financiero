<?php

declare(strict_types=1);

namespace App\Console\Rector;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\ConfiguredCodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Quotes bare-word array keys: $_POST[codpag] → $_POST['codpag'].
 *
 * Before PHP 8 an undefined constant evaluated to its own name as a string
 * (with a warning), so legacy code wrote keys without quotes. PHP 8 throws
 * `Error: Undefined constant` instead. Replacing the constant with a string
 * of the same name keeps the PHP 7 value exactly.
 *
 * A bare word is left alone when it is a real constant: true/false/null, any
 * constant PHP itself defines (E_ALL, MYSQLI_ASSOC, ...), any name passed as
 * configuration (the app's define()/const names), and any name the same file
 * declares with define() or const.
 *
 * Inside double-quoted strings "$a[key]" is already parsed as a string key,
 * so only "{$a[key]}" and code outside strings are rewritten.
 *
 * Rector's SensitiveConstantNameRector is not a substitute: it rewrites
 * $_GET[codpag] to $_GET[\CODPAG], which is still undefined.
 */
final class QuoteBareWordArrayKeyRector extends AbstractRector implements ConfigurableRectorInterface
{
    /**
     * @var array<string, true>
     */
    private array $knownConstants = [];

    /**
     * @var array<string, array<string, true>>
     */
    private array $fileConstantsByPath = [];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Quote bare-word array keys that are not defined constants', [
            new ConfiguredCodeSample(
                '$id = $_POST[codpag] . $row[ROOT_PATH];',
                "\$id = \$_POST['codpag'] . \$row[ROOT_PATH];",
                ['ROOT_PATH'],
            ),
        ]);
    }

    /**
     * @param  list<string>  $configuration  Constant names defined by the app at runtime.
     */
    public function configure(array $configuration): void
    {
        $this->knownConstants = array_fill_keys($configuration, true);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [ArrayDimFetch::class, ArrayItem::class];
    }

    /**
     * @param  ArrayDimFetch|ArrayItem  $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node instanceof ArrayDimFetch) {
            $string = $this->quoteIfBareWord($node->dim);
            if ($string === null) {
                return null;
            }
            $node->dim = $string;

            return $node;
        }

        $string = $this->quoteIfBareWord($node->key);
        if ($string === null) {
            return null;
        }
        $node->key = $string;

        return $node;
    }

    private function quoteIfBareWord(?Expr $expr): ?String_
    {
        if (! $expr instanceof ConstFetch) {
            return null;
        }

        // Rector resolves names to fully qualified ones; only a bare word as
        // written in the source (not \FOO or Ns\FOO) is a candidate.
        $writtenName = $expr->name->getAttribute(AttributeKey::ORIGINAL_NAME);
        if (! $writtenName instanceof Name || ! $writtenName->isUnqualified()) {
            return null;
        }

        $name = $writtenName->toString();
        if ($this->isDefinedConstant($name)) {
            return null;
        }

        return new String_($name, ['kind' => String_::KIND_SINGLE_QUOTED]);
    }

    private function isDefinedConstant(string $name): bool
    {
        if (in_array(strtolower($name), ['true', 'false', 'null'], true)) {
            return true;
        }

        if (isset($this->knownConstants[$name]) || defined($name)) {
            return true;
        }

        return isset($this->fileConstants()[$name]);
    }

    /**
     * Names the current file declares with define('X', ...) or const X = ....
     *
     * @return array<string, true>
     */
    private function fileConstants(): array
    {
        $file = $this->getFile();
        $path = $file->getFilePath();

        if (! isset($this->fileConstantsByPath[$path])) {
            preg_match_all(
                '/\bdefine\s*\(\s*[\'"]([A-Za-z_]\w*)[\'"]|\bconst\s+([A-Za-z_]\w*)\s*=/',
                $file->getOriginalFileContent(),
                $matches,
            );
            $names = array_filter([...$matches[1], ...$matches[2]]);
            $this->fileConstantsByPath = [$path => array_fill_keys($names, true)];
        }

        return $this->fileConstantsByPath[$path];
    }
}
