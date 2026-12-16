<?php

declare(strict_types=1);

namespace App\Console\Rector\LegacyInterface;

use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Restyles the legacy button bar as the toolbar of the new interface.
 *
 * Legacy pages hand-write their buttons in a flat bar; the new interface
 * (Vistas/Templates/navButtons.php) floats the bar as a card, groups the
 * buttons on the left and puts the menu option search, which replaces the
 * shortcut box of menu_desplegable(), on the right:
 *
 *   <div class="bg-white group-btn p-1"> ...buttons... </div>
 *   →
 *   <div class="justify-between bg-white group-btn ... shadow" id="newNavStyle">
 *       <div class="d-flex"> ...buttons... </div>
 *       <?php getTemplateLegacy('legacyMenuSearch'); ?>
 *   </div>
 *
 * The buttons are kept as they are. Pages that do not load funciones.inc
 * (where getTemplateLegacy() lives), bars with other classes or ids, bars
 * whose closing </div> cannot be found, and bars with a PHP block that
 * prints a div are left alone.
 */
final class RestyleLegacyToolbarRector extends AbstractInlineHtmlRector
{
    public const TOOLBAR_CLASS = 'justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow';

    private const LEGACY_CLASSES = ['bg-white', 'group-btn', 'p-1'];

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Restyle the legacy button bar as the new interface toolbar', [
            new CodeSample(
                <<<'CODE_SAMPLE'
<div class="bg-white group-btn p-1">
    <button type="button" onclick="guardar()" class="btn btn-white">Guardar</button>
</div>
CODE_SAMPLE,
                <<<'CODE_SAMPLE'
<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    <div class="d-flex">
    <button type="button" onclick="guardar()" class="btn btn-white">Guardar</button>
</div>
    <?php getTemplateLegacy('legacyMenuSearch'); ?>
</div>
CODE_SAMPLE,
            ),
        ]);
    }

    protected function refactorTemplate(InlineHtmlTemplate $template): void
    {
        // The search comes from getTemplateLegacy(), defined in funciones.inc.
        if (! $template->contains('funciones.inc')) {
            return;
        }

        $html = $template->html();
        $offset = 0;
        while (preg_match('~(?<indent>^[ \t]*)?<div\b(?<attrs>[^>]*)>~mi', $html, $open, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL, $offset) === 1) {
            $openStart = $open[0][1];
            $openEnd = $openStart + strlen($open[0][0]);
            $offset = $openEnd;
            if (! $this->isLegacyToolbar($open['attrs'][0])) {
                continue;
            }

            $closeStart = $this->findClosingDiv($html, $openEnd);
            if ($closeStart === null || $template->hasBlockContaining('div', $openEnd, $closeStart)) {
                continue;
            }

            $indent = $open['indent'][0] ?? '';
            $close = '</div>'."\n".$indent."\t"."<?php getTemplateLegacy('legacyMenuSearch'); ?>"."\n".$indent.'</div>';
            $html = substr($html, 0, $closeStart).$close.substr($html, $closeStart + strlen('</div>'));

            $opener = $indent.'<div class="'.self::TOOLBAR_CLASS.'" id="newNavStyle">'."\n".$indent."\t".'<div class="d-flex">';
            $html = substr($html, 0, $openStart).$opener.substr($html, $openEnd);
            $offset = $openStart + strlen($opener);
        }

        $template->setHtml($html);
    }

    /**
     * A div whose classes are exactly the legacy bar's, with no id other than
     * the newNavStyle some bars already carry.
     */
    private function isLegacyToolbar(string $attributes): bool
    {
        if (preg_match('~^\s*class=(["\'])(?<class>[^"\']*)\1\s*(?:id=(["\'])newNavStyle\3\s*)?$~i', $attributes, $matches) !== 1) {
            return false;
        }

        $classes = preg_split('~\s+~', trim($matches['class']));
        sort($classes);

        return $classes === self::LEGACY_CLASSES;
    }

    /**
     * Offset of the </div> closing the div opened right before $from.
     */
    private function findClosingDiv(string $html, int $from): ?int
    {
        $depth = 1;
        preg_match_all('~<div\b[^>]*>|</div\s*>~i', $html, $tags, PREG_OFFSET_CAPTURE, $from);
        foreach ($tags[0] as [$tag, $position]) {
            $depth += str_starts_with($tag, '</') ? -1 : 1;
            if ($depth === 0) {
                return str_starts_with(strtolower($tag), '</div>') ? $position : null;
            }
        }

        return null;
    }
}
