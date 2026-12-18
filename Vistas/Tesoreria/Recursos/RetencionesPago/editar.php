<?php headerAdmin($data); ?>
    <input type="hidden" value="<?= htmlspecialchars((string) $data['codigo'], ENT_QUOTES, 'UTF-8') ?>" ref="strEditar">
    <div v-if="isCargado">
<?php require __DIR__.'/_formulario.php'; ?>
    </div>
    <p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
<?php footerAdmin($data); ?>
