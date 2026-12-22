<?php
/**
 * Plan anual de adquisiciones > Visualizar: el número con sus vecinos y el
 * estado; los datos (_consulta.php) o, mientras nada use el PAA, el
 * formulario (_formulario.php); y lo que lo usa.
 */
headerAdmin($data);
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '0' ?>" ref="isEditable">
    <input type="hidden" value="<?= (int) $data['id'] ?>" ref="intId">
    <template v-if="objPaa">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">
                <template v-if="isEditable">Nada usa este PAA todavía: puede modificarlo o anularlo.</template>
                <template v-else>{{ strMotivo }} Solo puede consultarlo e imprimir su constancia.</template>
            </p>
            <estado-formulario v-if="isEditable" modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.previous" title="PAA anterior" @click="ver(objVecinos.previous)">&lt;</button>
                        <input type="text" class="cdp-ver__numero" v-model="strNumero" inputmode="numeric" aria-label="Número del PAA" title="Escriba otro número y pulse Enter para abrirlo" @change="irA()">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.next" title="PAA siguiente" @click="ver(objVecinos.next)">&gt;</button>
                    </span>
                    <span class="panel-formulario__etiqueta">Vigencia {{ objPaa.year }}</span>
                    <span class="badge" :class="objPaa.annulled ? 'badge-danger' : 'badge-success'">{{ objPaa.annulled ? 'Anulado' : 'Activo' }}</span>
                </div>
            </header>
        </section>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.($data['editable'] ? '/_formulario.php' : '/_consulta.php'); ?>
            </div>
        </div>
    </template>
    <div v-else-if="strError" class="panel-formulario__vacio"><strong>{{ strError }}</strong></div>
<?php footerAdmin($data); ?>
