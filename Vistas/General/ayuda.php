<?php
/**
 * Ayuda (principal/ayuda): App\Help\HelpPage's page, or null when the help
 * can't be read. Plain PHP: nothing here waits for Vue, and the articles'
 * HTML is never compiled as a Vue template.
 *
 * @var array{help: array<string, mixed>|null, homeUrl: string, term: string} $data
 */
$help = $data['help'];
$e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$articles = static fn (int $count): string => $count === 1 ? '1 artículo' : $count.' artículos';
headerAdmin($data);
?>

<div class="help-center">
    <aside class="help-nav">
        <form class="help-search" method="get" action="<?= $e($data['homeUrl']) ?>" role="search">
            <div class="form-control">
                <label class="form-label" for="help-search">Buscar en la ayuda:</label>
                <div class="d-flex gap-2">
                    <input type="search" id="help-search" name="buscar" value="<?= $e($data['term']) ?>" placeholder="Título o contenido" minlength="2" required>
                    <button type="submit" class="btn btn-primary">Buscar</button>
                </div>
            </div>
        </form>

        <?php if ($help !== null && $help['modules'] !== []) { ?>
        <?php /* One module open at a time: <details> sharing a name close each other. */ ?>
        <nav class="help-modules" aria-label="Artículos por módulo">
            <?php foreach ($help['modules'] as $module) { ?>
            <details class="help-module<?= $module['current'] ? ' is-current' : '' ?>" name="help-modules"<?= $module['open'] ? ' open' : '' ?>>
                <summary>
                    <span><?= $e($module['name']) ?></span>
                    <span class="help-count"><?= count($module['articles']) ?></span>
                </summary>
                <ul>
                    <?php foreach ($module['articles'] as $link) { ?>
                    <li><a href="<?= $e($link['url']) ?>"<?= $link['current'] ? ' class="is-current" aria-current="page"' : '' ?>><?= $e($link['title']) ?></a></li>
                    <?php } ?>
                </ul>
            </details>
            <?php } ?>
        </nav>
        <?php } ?>
    </aside>

    <section class="help-main">
        <?php if ($help === null) { ?>
            <p class="help-alert" role="alert"><?= $e(App\Help\HelpPage::UNAVAILABLE) ?></p>

        <?php } elseif ($help['search'] !== null) { ?>
            <nav class="help-breadcrumb" aria-label="Ruta"><a href="<?= $e($data['homeUrl']) ?>">Ayuda</a> › Búsqueda</nav>
            <h1 class="help-title">Resultados para «<?= $e($help['search']['term']) ?>»</h1>
            <?php if ($help['notice'] !== null) { ?>
            <p class="help-alert" role="alert"><?= $e($help['notice']) ?></p>
            <?php } elseif ($help['search']['results'] === []) { ?>
            <p class="help-empty">No se encontraron artículos. Pruebe con otras palabras o revise los módulos de la izquierda.</p>
            <?php } else { ?>
            <p class="help-lead"><?= $articles(count($help['search']['results'])) ?></p>
            <ul class="help-results">
                <?php foreach ($help['search']['results'] as $result) { ?>
                <li>
                    <a href="<?= $e($result['url']) ?>">
                        <span class="help-result-module"><?= $e($result['module']) ?></span>
                        <span class="help-result-title"><?= $e($result['title']) ?></span>
                    </a>
                </li>
                <?php } ?>
            </ul>
            <?php } ?>

        <?php } elseif ($help['article'] !== null) { ?>
            <nav class="help-breadcrumb" aria-label="Ruta"><a href="<?= $e($data['homeUrl']) ?>">Ayuda</a> › <a href="<?= $e($help['article']['moduleUrl']) ?>"><?= $e($help['article']['module']) ?></a></nav>
            <h1 class="help-title"><?= $e($help['article']['title']) ?></h1>
            <article class="help-article">
                <?= $help['article']['html'] /* HTML from the help API, rendered there from the site's Markdown with raw HTML stripped. */ ?>
            </article>

        <?php } elseif ($help['module'] !== null) { ?>
            <nav class="help-breadcrumb" aria-label="Ruta"><a href="<?= $e($data['homeUrl']) ?>">Ayuda</a> › Módulo</nav>
            <h1 class="help-title"><?= $e($help['module']['name']) ?></h1>
            <p class="help-lead"><?= $articles(count($help['module']['articles'])) ?></p>
            <ul class="help-results">
                <?php foreach ($help['module']['articles'] as $link) { ?>
                <li><a href="<?= $e($link['url']) ?>"><span class="help-result-title"><?= $e($link['title']) ?></span></a></li>
                <?php } ?>
            </ul>

        <?php } elseif ($help['notice'] !== null) { ?>
            <nav class="help-breadcrumb" aria-label="Ruta"><a href="<?= $e($data['homeUrl']) ?>">Ayuda</a></nav>
            <p class="help-alert" role="alert"><?= $e($help['notice']) ?></p>

        <?php } else { ?>
            <h1 class="help-title">¿En qué le podemos ayudar?</h1>
            <p class="help-lead">Aquí encontrará artículos que explican paso a paso cómo usar el sistema. Elija un módulo o busque el artículo por título o contenido.</p>
            <?php if ($help['modules'] === []) { ?>
            <p class="help-empty">Todavía no hay artículos de ayuda para sus módulos.</p>
            <?php } else { ?>
            <div class="help-cards">
                <?php foreach ($help['modules'] as $module) { ?>
                <section class="help-card">
                    <h2>
                        <a href="<?= $e($module['url']) ?>"><?= $e($module['name']) ?></a>
                        <span class="help-count"><?= count($module['articles']) ?></span>
                    </h2>
                    <ul>
                        <?php foreach ($module['preview'] as $link) { ?>
                        <li><a href="<?= $e($link['url']) ?>"><?= $e($link['title']) ?></a></li>
                        <?php } ?>
                    </ul>
                    <?php if (count($module['articles']) > count($module['preview'])) { ?>
                    <a class="help-card-more" href="<?= $e($module['url']) ?>">Ver los <?= count($module['articles']) ?> artículos</a>
                    <?php } ?>
                </section>
                <?php } ?>
            </div>
            <?php } ?>
        <?php } ?>
    </section>
</div>

<?php footerAdmin($data); ?>
