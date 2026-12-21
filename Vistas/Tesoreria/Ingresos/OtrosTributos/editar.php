<?php headerAdmin($data); ?>
    <input type="hidden" value="<?= htmlspecialchars((string) $data['codigo'], ENT_QUOTES, 'UTF-8') ?>" ref="strEditar">
    <?php /* The box fills the window; the lines table takes the height left, and the body scrolls on short windows. */ ?>
    <div v-if="isCargado" class="page-scroll-body d-flex flex-column">
<?php require __DIR__.'/_formulario.php'; ?>
    </div>
    <p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
<?php footerAdmin($data); ?>
