<?php
/**
 * Publicaciones (principal/publicaciones): every active publication, or the
 * reader page of one. Plain PHP: nothing here waits for Vue, and the
 * publications' HTML is never compiled as a Vue template.
 *
 * @var array{publication: App\Home\Publications\Publication|null, publications: list<App\Home\Publications\Publication>, notice: string|null, listUrl: string, appUrl: string} $data
 */
use App\Home\Publications\PublicationSource;
use App\Home\Publications\PublicationDialog;

$e = App\Html::escape(...);
$day = static fn (string $date): string => (string) date_create($date)?->format('d/m/Y');
$publication = $data['publication'];
headerAdmin($data);
?>
<div class="publications-page">
    <?php if ($publication !== null) { ?>
    <nav class="help-breadcrumb" aria-label="Ruta"><a href="<?= $e($data['listUrl']) ?>">Publicaciones</a> › <?= $publication->source === PublicationSource::General ? 'General' : 'De la entidad' ?></nav>
    <article class="publication-reader is-<?= $e($publication->importance->value) ?>">
        <header>
            <p class="publication-meta">
                <span><?= $e($day($publication->date)) ?></span>
                <?php if ($publication->source === PublicationSource::General) { ?><span class="publication-source">General · Ideal 10</span><?php } ?>
                <?php if ($publication->importance->standsOut()) { ?><span class="publication-importance is-<?= $e($publication->importance->value) ?>"><?= $e($publication->importance->label()) ?></span><?php } ?>
            </p>
            <h1 class="help-title"><?= $e($publication->title) ?></h1>
        </header>
        <?php if ($publication->imageUrl !== null) { ?>
        <img class="publication-cover-image" src="<?= $e($publication->imageUrl) ?>" alt="">
        <?php } ?>
        <div class="help-article">
            <?= $publication->html /* Rendered from Markdown with raw HTML stripped (MarkdownRenderer here, or the API). */ ?>
        </div>
        <?php if ($publication->link !== null) { ?>
        <p><a class="btn btn-primary" href="<?= $e($publication->link) ?>" target="_blank" rel="noopener noreferrer">Abrir enlace</a></p>
        <?php } ?>
    </article>

    <?php } elseif ($data['notice'] !== null) { ?>
    <nav class="help-breadcrumb" aria-label="Ruta"><a href="<?= $e($data['listUrl']) ?>">Publicaciones</a></nav>
    <p class="help-alert" role="alert"><?= $e($data['notice']) ?></p>

    <?php } else { ?>
    <h1 class="help-title">Publicaciones</h1>
    <p class="help-lead">Los avisos de Ideal 10 para todas las entidades y los de su entidad.</p>
    <?php if ($data['publications'] === []) { ?>
    <p class="help-empty">No hay publicaciones vigentes.</p>
    <?php } else { ?>
    <ul class="publication-cards">
        <?php foreach ($data['publications'] as $item) { ?>
        <li class="publication-card is-<?= $e($item->importance->value) ?>">
            <a href="<?= $e($item->url($data['appUrl'])) ?>"<?= PublicationDialog::linkAttributes($item) ?>>
                <?php if ($item->imageUrl !== null) { ?><img src="<?= $e($item->imageUrl) ?>" alt="" loading="lazy"><?php } ?>
                <span class="publication-meta">
                    <span><?= $e($day($item->date)) ?></span>
                    <?php if ($item->source === PublicationSource::General) { ?><span class="publication-source">General</span><?php } ?>
                    <?php if ($item->importance->standsOut()) { ?><span class="publication-importance is-<?= $e($item->importance->value) ?>"><?= $e($item->importance->label()) ?></span><?php } ?>
                </span>
                <span class="publication-card-title"><?= $e($item->title) ?></span>
            </a>
        </li>
        <?php } ?>
    </ul>
    <?php foreach ($data['publications'] as $item) { echo PublicationDialog::dialog($item); } ?>
    <?php } ?>
    <?php } ?>
</div>
<?php footerAdmin($data); ?>
