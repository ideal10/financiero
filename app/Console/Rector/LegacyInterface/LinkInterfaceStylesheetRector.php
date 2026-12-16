<?php

declare(strict_types=1);

namespace App\Console\Rector\LegacyInterface;

use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;

/**
 * Links css/style.css, the stylesheet of the new interface, after the legacy ones.
 *
 * css/css2.css, css3.css and css4.css each embed an old copy of style.css
 * (blue palette, no sidebar or toolbar card classes), and most legacy pages
 * link only those. style.css goes right after the last of them, so it wins
 * over the old copies while the page's own <style> blocks still win over it:
 *
 *   <link href="css/css2.css" rel="stylesheet" type="text/css" />
 *   →
 *   <link href="css/css2.css" rel="stylesheet" type="text/css" />
 *   <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
 *
 * Without a legacy stylesheet it goes right before </head>. Only pages with
 * the legacy header or the new layout (legacySidebar) are touched; pages already linking
 * style.css, and pages without a single </head>, are left alone.
 */
final class LinkInterfaceStylesheetRector extends AbstractInlineHtmlRector
{
    public const STYLESHEET = '<link href="css/style.css?<?php echo filemtime(\'css/style.css\'); ?>" rel="stylesheet" type="text/css" />';

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition('Link css/style.css after the legacy stylesheets', [
            new CodeSample(
                <<<'CODE_SAMPLE'
<head>
    <link href="css/css2.css" rel="stylesheet" type="text/css" />
    <script src="css/programas.js"></script>
</head>
CODE_SAMPLE,
                <<<'CODE_SAMPLE'
<head>
    <link href="css/css2.css" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script src="css/programas.js"></script>
</head>
CODE_SAMPLE,
            ),
        ]);
    }

    protected function refactorTemplate(InlineHtmlTemplate $template): void
    {
        // Only pages with the legacy header or the new layout: popups and
        // embedded windows keep their own look.
        $hasInterface = $template->contains('barra_imagenes(') || $template->contains("'legacySidebar'");
        if (! $hasInterface || $template->contains('css/style.css')) {
            return;
        }

        $html = $template->html();
        if (preg_match_all('~</head\s*>~i', $html, $heads, PREG_OFFSET_CAPTURE) !== 1) {
            return;
        }
        $headEnd = $heads[0][0][1];

        $legacyLinks = '~(?<indent>^[ \t]*)?<link\b[^>]*\bhref=(["\'])css/css\d+z?\.css[^"\']*\2[^>]*>~mi';
        preg_match_all($legacyLinks, substr($html, 0, $headEnd), $links, PREG_SET_ORDER | PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);
        if ($links !== []) {
            $last = end($links);
            $at = $last[0][1] + strlen($last[0][0]);
            $insert = "\n".($last['indent'][0] ?? '').self::STYLESHEET;
        } else {
            preg_match('~(^[ \t]*)?</head~mi', $html, $head, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);
            $at = $head[0][1];
            $indent = $head[1][0] ?? null;
            $insert = $indent === null ? self::STYLESHEET : $indent."\t".self::STYLESHEET."\n";
        }

        $template->setHtml(substr($html, 0, $at).$insert.substr($html, $at));
    }
}
