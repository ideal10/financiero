<?php

declare(strict_types=1);

namespace App\Console\Rector;

use App\Database\QueryPlaceholders;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Drops the values passed to a Mysql query method when the statement has no
 * placeholder to bind them to.
 *
 * Mysql::update()/insert()/select()/... prepare the statement and bind the
 * values, and PDO throws HY093 ("number of bound variables does not match
 * number of tokens") for every value without a placeholder. A migration
 * that passed [0] to an ALTER TABLE broke the login, which runs pending
 * migrations:
 *
 *   $this->con->update("ALTER TABLE t ADD COLUMN a INT", [0]) → $this->con->update("ALTER TABLE t ADD COLUMN a INT", [])
 *
 * Only statements written as a literal (or an interpolated string whose
 * literal parts have no placeholder) are rewritten; a statement that has
 * placeholders but a different number of values cannot be fixed here and is
 * caught by MigrationQueryValuesTest.
 */
final class DropUnboundQueryValuesRector extends AbstractRector
{
    /**
     * The Mysql methods that bind their second argument to the statement.
     */
    private const array QUERY_METHODS = [
        'insert', 'update', 'delete', 'select', 'select_all',
        'select_all_conparametros', 'delete_conparametros',
    ];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Drop the values passed to a Mysql query without placeholders', [
            new CodeSample(
                '$this->con->update("ALTER TABLE t ADD COLUMN a INT", [0]);',
                '$this->con->update("ALTER TABLE t ADD COLUMN a INT", []);',
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [MethodCall::class];
    }

    /**
     * @param  MethodCall  $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node->isFirstClassCallable()) {
            return null;
        }

        $method = $this->getName($node->name);
        if ($method === null || ! in_array(strtolower($method), self::QUERY_METHODS, true)) {
            return null;
        }

        $args = $node->getArgs();
        if (count($args) < 2 || $this->hasUnusualArgument($args)) {
            return null;
        }

        $values = $args[1]->value;
        if (! $values instanceof Array_ || $values->items === []) {
            return null;
        }

        $statement = $this->literalStatement($args[0]->value);
        if ($statement === null || QueryPlaceholders::count($statement) !== 0) {
            return null;
        }

        $args[1]->value = new Array_([], ['kind' => Array_::KIND_SHORT]);

        return $node;
    }

    /**
     * @param  list<Arg>  $args
     */
    private function hasUnusualArgument(array $args): bool
    {
        foreach ($args as $arg) {
            if ($arg->unpack || $arg->name !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * The statement's literal text, with each interpolated expression replaced
     * by a neutral token, or null when the statement is not a string literal.
     */
    private function literalStatement(Expr $statement): ?string
    {
        if ($statement instanceof String_) {
            return $statement->value;
        }

        if (! $statement instanceof InterpolatedString) {
            return null;
        }

        $text = '';
        foreach ($statement->parts as $part) {
            $text .= $part instanceof InterpolatedStringPart ? $part->value : ' x ';
        }

        return $text;
    }
}
