<?php
/**
 * Procesos › Publicaciones › Buscar: the entity's publications, newest
 * first, with where each stands today. Plain PHP, no Vue.
 *
 * @var array{publications: list<array{publication: App\Home\Publications\EntityPublication, status: string}>, viewUrl: string} $data
 */
$e = App\Html::escape(...);
$statuses = [
    'active' => ['Vigente', 'badge-success'],
    'scheduled' => ['Programada', 'badge-primary'],
    'expired' => ['Vencida', 'badge-danger'],
    'draft' => ['Borrador', 'badge-warning'],
];
$day = static fn (?string $date): string => $date === null ? 'Sin fin' : (string) date_create($date)?->format('d/m/Y');
headerAdmin($data);
?>
<p class="publications-lead">Las publicaciones de la entidad aparecen en el inicio de todos sus usuarios, junto a las generales de Ideal 10, mientras estén publicadas y entre su fecha de publicación y la de fin. Las urgentes, además, se anuncian al iniciar sesión.</p>
<div class="table-responsive overflow-auto">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Título</th>
                <th>Importancia</th>
                <th>Publicación</th>
                <th>Fin</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data['publications'] as $row) {
                $publication = $row['publication'];
                [$statusLabel, $statusClass] = $statuses[$row['status']];
                $url = $data['viewUrl'].$publication->id;
            ?>
            <tr ondblclick="window.location.href='<?= $e($url) ?>'">
                <td><?= $e($publication->title) ?></td>
                <td class="text-center"><?php if ($publication->importance->standsOut()) { ?><span class="publication-importance is-<?= $e($publication->importance->value) ?>"><?= $e($publication->importance->label()) ?></span><?php } else { ?>Normal<?php } ?></td>
                <td class="text-center"><?= $e($day($publication->startsOn)) ?></td>
                <td class="text-center"><?= $e($day($publication->endsOn)) ?></td>
                <td class="text-center"><span class="badge <?= $statusClass ?>"><?= $statusLabel ?></span></td>
                <td class="text-center"><a class="btn btn-primary" href="<?= $e($url) ?>">Ver</a></td>
            </tr>
            <?php } ?>
            <?php if ($data['publications'] === []) { ?>
            <tr><td colspan="6" class="text-center">La entidad aún no tiene publicaciones.</td></tr>
            <?php } ?>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>
