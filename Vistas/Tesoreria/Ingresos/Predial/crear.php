<?php headerAdmin($data); ?>
    <?php /* The box fills the window; the lines table takes the height left, and the body scrolls on short windows. */ ?>
    <div v-if="isCargado" class="page-scroll-body d-flex flex-column">
<?php require __DIR__.'/_formulario.php'; ?>
    </div>
<?php footerAdmin($data); ?>
