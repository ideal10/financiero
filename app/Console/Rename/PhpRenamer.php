<?php

declare(strict_types=1);

namespace App\Console\Rename;

use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use PhpToken;
use RuntimeException;

/**
 * Renames classes in PHP code by editing the bytes of each class reference
 * php-parser finds, so every other byte stays as it was (Rector would reprint
 * the files it touches). Enum cases, methods, constants and named arguments
 * that share a short name with a class are never touched: only names the
 * parser resolves as classes are.
 *
 * A reference keeps its spelling: `\Fqcn` stays fully qualified, an import is
 * rewritten and its implicit alias follows the new short name, an unqualified
 * sibling reference takes the new short name. A sibling that leaves the
 * namespace (`App\Budget\Signatory` to `App\Pdf`) gets a `use` line. Doc
 * comments follow the short names renamed in the file.
 *
 * canonical() is the other half, for modules:verify: the token stream of a
 * file with every class reference written as its resolved FQCN (mapped, for
 * the file before the step) and its imports apart, so two versions compare
 * equal only when nothing but class names changed.
 */
final class PhpRenamer
{
    private readonly Parser $parser;

    private readonly NodeFinder $finder;

    /**
     * @param  array<string, string>  $classMap  FQCN before => after
     */
    public function __construct(private readonly array $classMap)
    {
        $this->parser = (new ParserFactory())->createForHostVersion();
        $this->finder = new NodeFinder();
    }

    /**
     * The code with the classes of the map renamed. $declares is the FQCN of
     * the class the file declares when the file itself moves.
     *
     * @throws RuntimeException when the code does not parse or a new name would clash with one already in the file
     */
    public function rewrite(string $code, ?string $declares = null): string
    {
        $file = $this->analyze($code);
        $own = $declares !== null && isset($this->classMap[$declares]) ? [$declares, $this->classMap[$declares]] : null;
        if ($own !== null && count($file['namespaces']) > 1) {
            throw new RuntimeException('A moved file declares more than one namespace.');
        }
        $edits = [];
        $commentRenames = [];
        $imports = [];

        if ($own !== null && $file['namespaceNode'] !== null && MovedClass::namespaceOf($own[1]) !== $file['namespace']) {
            $edits[] = self::edit($file['namespaceNode']->name, MovedClass::namespaceOf($own[1]));
        }

        $newFileNamespace = $own !== null ? MovedClass::namespaceOf($own[1]) : $file['namespace'];
        foreach ($file['aliases'] as $alias) {
            $final = $this->classMap[$alias['name']] ?? $alias['name'];
            if ($this->becomesSibling($file, $alias, $final, $newFileNamespace)) {
                $end = $alias['use']->getEndFilePos();
                $edits[] = [$alias['use']->getStartFilePos(), ($code[$end + 1] ?? '') === "\n" ? $end + 1 : $end, ''];
                if (MovedClass::shortName($final) !== $alias['alias']) {
                    $commentRenames[$alias['alias']] = MovedClass::shortName($final);
                }

                continue;
            }
            if (! isset($this->classMap[$alias['name']])) {
                continue;
            }
            $to = $this->classMap[$alias['name']];
            $edits[] = self::edit($alias['node']->name, $to);
            if (! $alias['explicit'] && MovedClass::shortName($to) !== $alias['alias']) {
                $this->assertFree(MovedClass::shortName($to), $file, $alias['alias']);
                $commentRenames[$alias['alias']] = MovedClass::shortName($to);
            }
        }

        foreach ($file['classLikes'] as $classLike) {
            if ($own !== null && $classLike->namespacedName?->toString() === $own[0] && MovedClass::shortName($own[1]) !== $classLike->name->toString()) {
                $this->assertFree(MovedClass::shortName($own[1]), $file, $classLike->name->toString());
                $edits[] = self::edit($classLike->name, MovedClass::shortName($own[1]));
                $commentRenames[$classLike->name->toString()] = MovedClass::shortName($own[1]);
            }
        }

        foreach ($file['references'] as $name) {
            $resolved = $name->getAttribute('resolvedName')->toString();
            if (! isset($this->classMap[$resolved])) {
                continue;
            }
            $to = $this->classMap[$resolved];
            $original = $name->toCodeString();
            $namespace = self::namespaceAt($file['namespaces'], $name->getStartFilePos());
            $newNamespace = $own !== null ? MovedClass::namespaceOf($own[1]) : $namespace;
            if ($name->isFullyQualified()) {
                $text = '\\'.$to;
            } elseif ($name->isQualified()) {
                $text = $namespace === '' && ! isset($file['aliases'][strtolower($name->getFirst())]) ? $to : '\\'.$to;
            } else {
                $alias = $file['aliases'][strtolower($original)] ?? null;
                if ($alias !== null && $alias['explicit']) {
                    continue;
                }
                $text = MovedClass::shortName($to);
                if ($alias === null && MovedClass::namespaceOf($to) !== $newNamespace && ! isset($imports[$to])) {
                    $this->assertFree($text, $file, null);
                    $imports[$to] = true;
                }
                if ($text !== $original) {
                    if ($alias === null) {
                        $this->assertFree($text, $file, $original);
                    }
                    $commentRenames[$original] = $text;
                }
            }
            if ($text !== $original) {
                $edits[] = self::edit($name, $text);
            }
        }

        if ($imports !== []) {
            if (count($file['namespaces']) > 1) {
                throw new RuntimeException('Needs an import but declares more than one namespace.');
            }
            $edits[] = $this->importEdit($file, array_keys($imports));
        }

        if ($own !== null) {
            $depth = substr_count(MovedClass::fileOf($own[1]), '/') - substr_count(MovedClass::fileOf($own[0]), '/');
            foreach ($this->rootDepths($file['statements']) as $depthNode) {
                $edits[] = self::edit($depthNode, (string) ($depthNode->value + $depth));
            }
        }

        if ($commentRenames !== []) {
            foreach (PhpToken::tokenize($code) as $token) {
                if ($token->is([T_COMMENT, T_DOC_COMMENT])) {
                    $renamed = self::renameInComment($token->text, $commentRenames);
                    if ($renamed !== $token->text) {
                        $edits[] = [$token->pos, $token->pos + strlen($token->text) - 1, $renamed];
                    }
                }
            }
        }

        return self::apply($code, $edits);
    }

    /**
     * The file as compared by modules:verify: tokens without whitespace, every
     * class reference and declaration written as its FQCN (through the map
     * when $mapped), imports taken apart. On the file before the step, pass
     * $mapped and, for a moved file, the class it declares; $text rewrites
     * comments and strings the way the step does.
     *
     * @return array{tokens: list<array{string, int}>, imports: list<string>, namespace: string}
     */
    public function canonical(string $code, bool $mapped, ?string $declares = null, ?TextRewriter $text = null): array
    {
        $file = $this->analyze($code);
        $map = $mapped ? $this->classMap : [];
        $own = $declares !== null && isset($map[$declares]) ? [$declares, $map[$declares]] : null;
        $spans = [];
        $imports = [];
        $commentRenames = [];

        foreach ($file['namespaces'] as $namespaceNode) {
            if ($namespaceNode->name !== null) {
                $namespace = $own !== null ? MovedClass::namespaceOf($own[1]) : $namespaceNode->name->toString();
                $spans[$namespaceNode->name->getStartFilePos()] = [$namespaceNode->name->getEndFilePos(), "namespace {$namespace}"];
            }
        }
        foreach ($this->finder->findInstanceOf($file['statements'], Node\Stmt\Use_::class) as $use) {
            $spans[$use->getStartFilePos()] = [$use->getEndFilePos(), ''];
        }
        foreach ($file['aliases'] as $alias) {
            $imports[] = ($map[$alias['name']] ?? $alias['name']).($alias['explicit'] ? ' as '.$alias['alias'] : '');
            if (! $alias['explicit'] && isset($map[$alias['name']]) && MovedClass::shortName($map[$alias['name']]) !== $alias['alias']) {
                $commentRenames[$alias['alias']] = MovedClass::shortName($map[$alias['name']]);
            }
        }
        foreach ($file['classLikes'] as $classLike) {
            $declared = $classLike->namespacedName?->toString() ?? $classLike->name->toString();
            $spans[$classLike->name->getStartFilePos()] = [$classLike->name->getEndFilePos(), 'class '.($map[$declared] ?? $declared)];
            if ($own !== null && $declared === $own[0] && MovedClass::shortName($own[1]) !== $classLike->name->toString()) {
                $commentRenames[$classLike->name->toString()] = MovedClass::shortName($own[1]);
            }
        }
        foreach ($file['references'] as $name) {
            $resolved = $name->getAttribute('resolvedName')->toString();
            $spans[$name->getStartFilePos()] = [$name->getEndFilePos(), '\\'.($map[$resolved] ?? $resolved)];
            $alias = $file['aliases'][strtolower($name->toString())] ?? null;
            if (isset($map[$resolved]) && $name->isUnqualified() && ! ($alias['explicit'] ?? false) && MovedClass::shortName($map[$resolved]) !== $name->toString()) {
                $commentRenames[$name->toString()] = MovedClass::shortName($map[$resolved]);
            }
        }
        if ($own !== null) {
            $depth = substr_count(MovedClass::fileOf($own[1]), '/') - substr_count(MovedClass::fileOf($own[0]), '/');
            foreach ($this->rootDepths($file['statements']) as $depthNode) {
                $spans[$depthNode->getStartFilePos()] = [$depthNode->getEndFilePos(), (string) ($depthNode->value + $depth)];
            }
        }

        $tokens = [];
        $skipUntil = -1;
        foreach (PhpToken::tokenize($code) as $token) {
            if ($token->pos <= $skipUntil || $token->is(T_WHITESPACE)) {
                continue;
            }
            if (isset($spans[$token->pos])) {
                [$skipUntil, $canonical] = $spans[$token->pos];
                if ($canonical !== '') {
                    $tokens[] = [$canonical, $token->line];
                }

                continue;
            }
            $value = $token->text;
            if ($mapped && $token->is([T_COMMENT, T_DOC_COMMENT, T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_INLINE_HTML])) {
                if ($token->is([T_COMMENT, T_DOC_COMMENT])) {
                    $value = self::renameInComment($value, $commentRenames);
                }
                $value = $text?->rewrite($value) ?? $value;
            }
            $tokens[] = [$token->is([T_COMMENT, T_DOC_COMMENT]) ? preg_replace('/\s+/', ' ', $value) : $value, $token->line];
        }
        sort($imports);

        return ['tokens' => $tokens, 'imports' => $imports, 'namespace' => $file['namespace']];
    }

    /**
     * Replaces whole short names in a comment, but not where they are part of
     * a FQCN (`\Name`), a member (`::Name`, `->Name`) or a variable.
     *
     * @param  array<string, string>  $renames
     */
    public static function renameInComment(string $comment, array $renames): string
    {
        if ($renames === []) {
            return $comment;
        }
        $names = array_keys($renames);
        usort($names, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        $pattern = '/(?<![\w\\\\$:>])(?:'.implode('|', array_map(fn (string $name): string => preg_quote($name, '/'), $names)).')(?!\w)/';

        return (string) preg_replace_callback($pattern, fn (array $match): string => $renames[$match[0]], $comment);
    }

    /**
     * @return array{
     *     statements: list<Node\Stmt>,
     *     namespace: string,
     *     namespaceNode: ?Node\Stmt\Namespace_,
     *     namespaces: list<Node\Stmt\Namespace_>,
     *     aliases: array<string, array{name: string, alias: string, explicit: bool, node: Node\UseItem, use: Node\Stmt\Use_}>,
     *     classLikes: list<Node\Stmt\ClassLike>,
     *     references: list<Node\Name>,
     * }
     */
    private function analyze(string $code): array
    {
        try {
            $statements = $this->parser->parse($code) ?? [];
        } catch (\PhpParser\Error $error) {
            throw new RuntimeException('Does not parse: '.$error->getMessage(), 0, $error);
        }
        $statements = (new NodeTraverser(new NameResolver(null, ['replaceNodes' => false])))->traverse($statements);

        $namespaces = $this->finder->findInstanceOf($statements, Node\Stmt\Namespace_::class);
        $namespaceNode = count($namespaces) === 1 ? $namespaces[0] : null;

        $aliases = [];
        foreach ($this->finder->findInstanceOf($statements, Node\Stmt\GroupUse::class) as $groupUse) {
            foreach ($groupUse->uses as $item) {
                if (isset($this->classMap[$groupUse->prefix->toString().'\\'.$item->name->toString()])) {
                    throw new RuntimeException('Imports a renamed class in a group use: split it first.');
                }
            }
        }
        foreach ($this->finder->findInstanceOf($statements, Node\Stmt\Use_::class) as $use) {
            foreach ($use->uses as $item) {
                $type = $item->type !== Node\Stmt\Use_::TYPE_UNKNOWN ? $item->type : $use->type;
                if ($type !== Node\Stmt\Use_::TYPE_NORMAL) {
                    continue;
                }
                $alias = $item->getAlias()->toString();
                if (isset($aliases[strtolower($alias)]) && $aliases[strtolower($alias)]['name'] !== $item->name->toString()) {
                    throw new RuntimeException("Imports two classes as {$alias} in different namespaces: rename by hand.");
                }
                $aliases[strtolower($alias)] = [
                    'name' => $item->name->toString(),
                    'alias' => $alias,
                    'explicit' => $item->alias !== null,
                    'node' => $item,
                    'use' => $use,
                ];
            }
        }

        return [
            'statements' => $statements,
            'namespace' => $namespaceNode?->name?->toString() ?? '',
            'namespaceNode' => $namespaceNode,
            'namespaces' => $namespaces,
            'aliases' => $aliases,
            'classLikes' => array_values(array_filter(
                $this->finder->findInstanceOf($statements, Node\Stmt\ClassLike::class),
                fn (Node\Stmt\ClassLike $classLike): bool => $classLike->name !== null,
            )),
            'references' => $this->finder->find($statements, fn (Node $node): bool => $node instanceof Node\Name && $node->hasAttribute('resolvedName')),
        ];
    }

    /**
     * Whether the step leaves an import pointing into the file's own
     * namespace (the class arrives there, or the file moves to the class's),
     * so the `use` line goes: Pint's no_unused_imports would flag it. Only a
     * one-class `use` with its implicit alias, in a file with one namespace,
     * that was not already redundant.
     *
     * @param  array{namespace: string, namespaces: list<Node\Stmt\Namespace_>}  $file
     * @param  array{name: string, explicit: bool, use: Node\Stmt\Use_}  $alias
     */
    private function becomesSibling(array $file, array $alias, string $final, string $newFileNamespace): bool
    {
        return count($file['namespaces']) === 1 && ! $alias['explicit'] && count($alias['use']->uses) === 1
            && MovedClass::namespaceOf($final) === $newFileNamespace
            && MovedClass::namespaceOf($alias['name']) !== $file['namespace'];
    }

    /**
     * The namespace a position of the file is in ('' for the global code).
     *
     * @param  list<Node\Stmt\Namespace_>  $namespaces
     */
    private static function namespaceAt(array $namespaces, int $position): string
    {
        foreach ($namespaces as $namespace) {
            if ($position >= $namespace->getStartFilePos() && $position <= $namespace->getEndFilePos()) {
                return $namespace->name?->toString() ?? '';
            }
        }

        return '';
    }

    /**
     * Fails when $name is already an import or a class declared in the file
     * (other than $except, the name it replaces).
     *
     * @param  array{aliases: array<string, array{alias: string}>, classLikes: list<Node\Stmt\ClassLike>}  $file
     */
    private function assertFree(string $name, array $file, ?string $except): void
    {
        $taken = array_map(fn (array $alias): string => $alias['alias'], $file['aliases']);
        foreach ($file['classLikes'] as $classLike) {
            $taken[] = $classLike->name->toString();
        }
        foreach ($taken as $existing) {
            if (strcasecmp($existing, $name) === 0 && ($except === null || strcasecmp($existing, $except) !== 0)) {
                throw new RuntimeException("{$name} is already a name in the file: rename by hand.");
            }
        }
    }

    /**
     * `use` lines after the last import, or after the namespace statement.
     *
     * @param  array{statements: list<Node\Stmt>, namespaceNode: ?Node\Stmt\Namespace_}  $file
     * @param  list<string>  $classes
     * @return array{int, int, string}
     */
    private function importEdit(array $file, array $classes): array
    {
        sort($classes);
        $lines = implode('', array_map(fn (string $class): string => "\nuse {$class};", $classes));
        $statements = $file['namespaceNode']?->stmts ?? $file['statements'];
        $lastUse = null;
        foreach ($statements as $statement) {
            if ($statement instanceof Node\Stmt\Use_ || $statement instanceof Node\Stmt\GroupUse) {
                $lastUse = $statement;
            }
        }
        if ($lastUse !== null) {
            $at = $lastUse->getEndFilePos() + 1;

            return [$at, $at - 1, $lines];
        }
        if ($file['namespaceNode']?->name === null) {
            throw new RuntimeException('Needs an import but declares no namespace.');
        }
        $at = $file['namespaceNode']->name->getEndFilePos() + 2;

        return [$at, $at - 1, "\n".$lines];
    }

    /**
     * The depth arguments of `dirname(__DIR__, N)`: a test that lands one
     * folder deeper (under tests/Unit/Modules/) still reaches the same root.
     *
     * @param  list<Node\Stmt>  $statements
     * @return list<Node\Scalar\Int_>
     */
    private function rootDepths(array $statements): array
    {
        $depths = [];
        foreach ($this->finder->findInstanceOf($statements, Node\Expr\FuncCall::class) as $call) {
            if ($call->name instanceof Node\Name && strtolower($call->name->toString()) === 'dirname' && count($call->args) === 2
                && $call->args[0] instanceof Node\Arg && $call->args[0]->value instanceof Node\Scalar\MagicConst\Dir
                && $call->args[1] instanceof Node\Arg && $call->args[1]->value instanceof Node\Scalar\Int_) {
                $depths[] = $call->args[1]->value;
            }
        }

        return $depths;
    }

    /**
     * @return array{int, int, string}
     */
    private static function edit(Node $node, string $text): array
    {
        return [$node->getStartFilePos(), $node->getEndFilePos(), $text];
    }

    /**
     * @param  list<array{int, int, string}>  $edits  start, end (inclusive; start - 1 to insert), text
     */
    private static function apply(string $code, array $edits): string
    {
        usort($edits, fn (array $a, array $b): int => $b[0] <=> $a[0]);
        foreach ($edits as [$start, $end, $text]) {
            $code = substr($code, 0, $start).$text.substr($code, $end + 1);
        }

        return $code;
    }
}
