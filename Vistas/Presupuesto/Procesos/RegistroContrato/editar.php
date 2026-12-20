<?php headerAdmin($data); ?>
    <input type="hidden" value="<?= htmlspecialchars((string) $data['id'], ENT_QUOTES, 'UTF-8') ?>" ref="intId">
    <template v-if="isCargado">
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
    <p v-else class="text-center fw-normal">Cargando…</p>
<?php footerAdmin($data); ?>
