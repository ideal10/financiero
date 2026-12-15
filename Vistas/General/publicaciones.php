<?php
/**
 * Publicaciones (principal/publicaciones): every active publication, or the
 * reader page of one. Plain PHP: nothing here waits for Vue, and the
 * publications' HTML is never compiled as a Vue template. The list's
 * filters and search only show when publicaciones.js runs.
 *
 * @var array{publication: App\Home\Publications\Publication|null, publications: list<App\Home\Publications\Publication>, notice: string|null, listUrl: string, appUrl: string} $data
 */
use App\Home\Publications\Importance;
use App\Home\Publications\PublicationSource;
use App\Home\Publications\PublicationDialog;

$e = App\Html::escape(...);
$day = static fn (string $date): string => (string) date_create($date)?->format('d/m/Y');
$publication = $data['publication'];
$publications = $data['publications'];
$count = static fn (callable $matches): int => count(array_filter($publications, $matches));
$filters = [
    ['key' => 'all', 'label' => 'Todas', 'total' => count($publications)],
    ['key' => 'urgent', 'label' => 'Urgentes', 'total' => $count(static fn ($item): bool => $item->importance === Importance::Urgent)],
    ['key' => 'important', 'label' => 'Importantes', 'total' => $count(static fn ($item): bool => $item->importance === Importance::Important)],
    ['key' => 'general', 'label' => 'Generales', 'total' => $count(static fn ($item): bool => $item->source === PublicationSource::General)],
    ['key' => 'entidad', 'label' => 'De la entidad', 'total' => $count(static fn ($item): bool => $item->source === PublicationSource::Entity)],
];
headerAdmin($data);
?>
<div class="publications-page">
    <?php if ($publication !== null) { ?>
    <nav class="help-breadcrumb" aria-label="Ruta"><a href="<?= $e($data['listUrl']) ?>">Publicaciones</a> › <?= $publication->source === PublicationSource::General ? 'General' : 'De la entidad' ?></nav>
    <article class="publication-reader is-<?= $e($publication->importance->value) ?>">
        <?php if ($publication->imageUrl !== null) { ?>
        <img class="publication-cover-image" src="<?= $e($publication->imageUrl) ?>" alt="">
        <?php } ?>
        <div class="publication-reader-body">
            <p class="publication-meta">
                <span><?= $e($day($publication->date)) ?></span>
                <span class="publication-source"><?= $publication->source === PublicationSource::General ? 'General · Ideal 10' : 'De la entidad' ?></span>
                <?php if ($publication->importance->standsOut()) { ?><span class="publication-importance is-<?= $e($publication->importance->value) ?>"><?= $e($publication->importance->label()) ?></span><?php } ?>
            </p>
            <h1 class="help-title"><?= $e($publication->title) ?></h1>
            <div class="help-article">
                <?= $publication->html /* Rendered from Markdown with raw HTML stripped (MarkdownRenderer here, or the API). */ ?>
            </div>
            <?php if ($publication->link !== null) { ?>
            <p class="publication-reader-link"><a class="btn btn-primary" href="<?= $e($publication->link) ?>" target="_blank" rel="noopener noreferrer">Abrir enlace</a></p>
            <?php } ?>
        </div>
    </article>

    <?php } elseif ($data['notice'] !== null) { ?>
    <nav class="help-breadcrumb" aria-label="Ruta"><a href="<?= $e($data['listUrl']) ?>">Publicaciones</a></nav>
    <p class="help-alert" role="alert"><?= $e($data['notice']) ?></p>

    <?php } else { ?>
    <header class="publications-header">
        <span class="publications-header-icon"><?= PublicationDialog::ICON ?></span>
        <div>
            <h1 class="help-title">Publicaciones <span class="home-panel-count"><?= count($publications) ?></span></h1>
            <p class="help-lead">Los avisos de Ideal 10 para todas las entidades y los de su entidad.</p>
        </div>
    </header>
    <?php if ($publications === []) { ?>
    <div class="publications-empty">
        <?= PublicationDialog::ICON ?>
        <p class="help-empty">No hay publicaciones vigentes.</p>
    </div>
    <?php } else { ?>
    <div class="publications-toolbar" data-publication-filters hidden>
        <div class="publications-filters" role="group" aria-label="Filtrar publicaciones">
            <?php foreach ($filters as $filter) { if ($filter['total'] === 0) { continue; } ?>
            <button type="button" class="publications-filter<?= $filter['key'] === 'all' ? ' is-active' : '' ?>" data-filter="<?= $e($filter['key']) ?>" aria-pressed="<?= $filter['key'] === 'all' ? 'true' : 'false' ?>"><?= $e($filter['label']) ?> <span><?= $filter['total'] ?></span></button>
            <?php } ?>
        </div>
        <input type="search" class="form-control publications-search" placeholder="Buscar publicación…" aria-label="Buscar publicación" data-publication-search>
    </div>
    <ul class="publication-cards">
        <?php foreach ($publications as $item) { ?>
        <li class="publication-card is-<?= $e($item->importance->value) ?>" data-importance="<?= $e($item->importance->value) ?>" data-source="<?= $e($item->source->value) ?>">
            <a href="<?= $e($item->url($data['appUrl'])) ?>"<?= PublicationDialog::linkAttributes($item) ?>>
                <span class="publication-card-cover">
                    <?php if ($item->imageUrl !== null) { ?><img src="<?= $e($item->imageUrl) ?>" alt="" loading="lazy"><?php } else { echo PublicationDialog::ICON; } ?>
                    <?php if ($item->importance->standsOut()) { ?><span class="publication-importance is-<?= $e($item->importance->value) ?>"><?= $e($item->importance->label()) ?></span><?php } ?>
                </span>
                <span class="publication-card-body">
                    <span class="publication-meta">
                        <span><?= $e($day($item->date)) ?></span>
                        <span class="publication-source"><?= $item->source === PublicationSource::General ? 'General' : 'De la entidad' ?></span>
                    </span>
                    <span class="publication-card-title"><?= $e($item->title) ?></span>
                    <span class="publication-card-excerpt"><?= $e($item->excerpt()) ?></span>
                    <span class="publication-card-more">Leer más</span>
                </span>
            </a>
        </li>
        <?php } ?>
    </ul>
    <p class="help-empty publications-no-match" data-publication-no-match hidden>Ninguna publicación coincide con la búsqueda.</p>
    <?php foreach ($publications as $item) { echo PublicationDialog::dialog($item); } ?>
    <?php } ?>
    <?php } ?>
</div>
<?php footerAdmin($data); ?>
