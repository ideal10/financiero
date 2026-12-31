<?php
/**
 * The top bar and the module menu of legacy pages (Components/appFrame.php).
 * Pages include it right inside the layout wrapper, and legacyHeader.php at
 * the top of the content: getTemplateLegacy('legacySidebar', ['modulo' => 'teso']).
 *
 * @var array{modulo?: string} $data
 */
use App\Database;
use App\Request;
use App\Storage\Branding;
use App\Stylebook\FrameFactory;

$appFrameUrl = Request::baseUrl();
$appFrameHasMenu = true;
$appFrame = (new FrameFactory(static fn (): ?array => Database::mysqli()->query(FrameFactory::ENTITY_QUERY)->fetch_assoc(), $appFrameUrl))->make(
    $_SESSION ?? [],
    $_SERVER['SCRIPT_NAME'],
    request_scheme().'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'],
    Branding::logoUrl(),
    moduleCode: (string) ($data['modulo'] ?? ''),
);
require __DIR__.'/Components/appFrame.php';
