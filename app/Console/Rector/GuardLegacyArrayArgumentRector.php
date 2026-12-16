<?php

declare(strict_types=1);

namespace App\Console\Rector;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\Cast\Array_ as ArrayCast;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\PrettyPrinter\Standard;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Keeps array functions called on request or session data returning what
 * PHP 7 returned when that data is missing or not an array.
 *
 * PHP 7 only warned when an internal function got a non-array where it
 * expected one, and returned null (count() returned 0 for null and 1 for a
 * scalar). PHP 8 throws a TypeError, so a form posted without a table, or a
 * page opened without posting, dies:
 *
 *   count($_POST['x'])       → count((array) $_POST['x'])
 *   array_values($_POST['x']) → is_array($_POST['x']) ? array_values($_POST['x']) : null
 *
 * Only arguments read from $_POST, $_GET, $_REQUEST or $_SESSION, and only in
 * the parameter that takes the array, are guarded, so the result is the PHP 7
 * one in every case, including what pages later save. (array) is not used
 * for the other functions because it turns PHP 7's null into 0 or [].
 */
final class GuardLegacyArrayArgumentRector extends AbstractRector
{
    private const SUPERGLOBALS = ['_POST', '_GET', '_REQUEST', '_SESSION'];

    private const GUARDED = 'legacyArrayArgumentGuarded';

    /**
     * Parameter positions that take an array, per function. 'any' guards
     * every argument, 'rest' every argument after the first, 'single' the
     * first one only when it is the only argument.
     *
     * @var array<string, list<int>|'any'|'rest'|'single'>
     */
    private const ARRAY_PARAMETERS = [
        'array_values' => [0], 'array_keys' => [0], 'array_sum' => [0], 'array_product' => [0],
        'array_unique' => [0], 'array_reverse' => [0], 'array_flip' => [0], 'array_filter' => [0],
        'array_slice' => [0], 'array_splice' => [0], 'array_count_values' => [0], 'array_column' => [0],
        'array_pop' => [0], 'array_shift' => [0], 'array_push' => [0], 'array_unshift' => [0],
        'array_key_first' => [0], 'array_key_last' => [0], 'array_rand' => [0], 'array_chunk' => [0],
        'array_fill_keys' => [0], 'array_pad' => [0], 'array_walk' => [0],
        'sort' => [0], 'rsort' => [0], 'asort' => [0], 'arsort' => [0], 'ksort' => [0], 'krsort' => [0],
        'usort' => [0], 'uasort' => [0], 'uksort' => [0], 'natsort' => [0], 'natcasesort' => [0],
        'reset' => [0], 'end' => [0], 'current' => [0], 'key' => [0], 'next' => [0], 'prev' => [0],
        'in_array' => [1], 'array_search' => [1], 'array_key_exists' => [1], 'key_exists' => [1],
        'implode' => [1], 'join' => [1],
        'array_merge' => 'any', 'array_merge_recursive' => 'any', 'array_replace' => 'any',
        'array_diff' => 'any', 'array_diff_key' => 'any', 'array_diff_assoc' => 'any',
        'array_intersect' => 'any', 'array_intersect_key' => 'any', 'array_combine' => 'any',
        'array_map' => 'rest',
        'max' => 'single', 'min' => 'single',
    ];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Guard array functions called on request or session data as PHP 7 behaved', [
            new CodeSample(
                '$n = count($_POST["rows"]); $_POST["rows"] = array_values($_POST["rows"]);',
                '$n = count((array) $_POST["rows"]); $_POST["rows"] = is_array($_POST["rows"]) ? array_values($_POST["rows"]) : null;',
            ),
        ]);
    }

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [Ternary::class, FuncCall::class];
    }

    /**
     * @param  Ternary|FuncCall  $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node instanceof Ternary) {
            $this->markAlreadyGuarded($node);

            return null;
        }

        if ($node->isFirstClassCallable() || $node->getAttribute(self::GUARDED) === true) {
            return null;
        }

        $name = $node->name instanceof Name ? strtolower($node->name->toString()) : null;
        if ($name === null) {
            return null;
        }

        if ($name === 'count' || $name === 'sizeof') {
            return $this->castCountArgument($node);
        }

        if (! isset(self::ARRAY_PARAMETERS[$name])) {
            return null;
        }

        $guarded = [];
        foreach ($this->arrayArgumentPositions($node, self::ARRAY_PARAMETERS[$name]) as $position) {
            $value = $node->getArgs()[$position]->value;
            if ($this->isRequestData($value)) {
                $guarded[] = $value;
            }
        }
        if ($guarded === []) {
            return null;
        }

        $condition = null;
        foreach ($guarded as $value) {
            $isArray = new FuncCall(new Name('is_array'), [new Arg(clone $value)]);
            $condition = $condition === null ? $isArray : new BooleanAnd($condition, $isArray);
        }
        $node->setAttribute(self::GUARDED, true);

        return new Ternary($condition, $node, new ConstFetch(new Name('null')));
    }

    private function castCountArgument(FuncCall $node): ?FuncCall
    {
        $args = $node->getArgs();
        if ($args === [] || ! $this->isRequestData($args[0]->value)) {
            return null;
        }

        $args[0]->value = new ArrayCast($args[0]->value);

        return $node;
    }

    /**
     * @param  list<int>|'any'|'rest'|'single'  $parameters
     * @return list<int>
     */
    private function arrayArgumentPositions(FuncCall $node, array|string $parameters): array
    {
        $count = count($node->getArgs());
        foreach ($node->args as $arg) {
            if (! $arg instanceof Arg || $arg->unpack || $arg->name !== null) {
                return [];
            }
        }

        return match ($parameters) {
            'any' => range(0, $count - 1),
            'rest' => $count > 1 ? range(1, $count - 1) : [],
            'single' => $count === 1 ? [0] : [],
            default => array_values(array_filter($parameters, fn (int $position): bool => $position < $count)),
        };
    }

    /**
     * An element of $_POST, $_GET, $_REQUEST or $_SESSION, at any depth.
     */
    private function isRequestData(Expr $expr): bool
    {
        if (! $expr instanceof ArrayDimFetch) {
            return false;
        }
        while ($expr instanceof ArrayDimFetch) {
            $expr = $expr->var;
        }

        return $expr instanceof Variable && is_string($expr->name) && in_array($expr->name, self::SUPERGLOBALS, true);
    }

    /**
     * Marks the calls in the true branch of a ternary whose condition already
     * checks is_array() on one of their arguments, so the ternaries this rule
     * produces and the code that guarded itself by hand are left alone.
     */
    private function markAlreadyGuarded(Ternary $node): void
    {
        if ($node->if === null) {
            return;
        }
        $checked = [];
        $this->collectIsArrayArguments($node->cond, $checked);
        if ($checked === []) {
            return;
        }

        $this->traverseNodesWithCallable($node->if, function (Node $inner) use ($checked): null {
            if ($inner instanceof FuncCall) {
                foreach ($inner->getArgs() as $arg) {
                    $value = $arg->value instanceof ArrayCast ? $arg->value->expr : $arg->value;
                    if (isset($checked[$this->printExpr($value)])) {
                        $inner->setAttribute(self::GUARDED, true);
                    }
                }
            }

            return null;
        });
    }

    /**
     * @param  array<string, true>  $checked
     */
    private function collectIsArrayArguments(Expr $condition, array &$checked): void
    {
        if ($condition instanceof BooleanAnd) {
            $this->collectIsArrayArguments($condition->left, $checked);
            $this->collectIsArrayArguments($condition->right, $checked);

            return;
        }
        if ($condition instanceof FuncCall && $this->isName($condition, 'is_array') && isset($condition->getArgs()[0])) {
            $checked[$this->printExpr($condition->getArgs()[0]->value)] = true;
        }
    }

    private function printExpr(Expr $expr): string
    {
        return (new Standard())->prettyPrintExpr($expr);
    }
}
