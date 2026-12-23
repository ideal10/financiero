<?php
/**
 * El código del ingreso con sus vecinos y su estado, en Editar
 * (ingreso_comun.js).
 *
 * @var string $nombreIngreso  expresión de Vue con el nombre
 */
?>
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.previous" title="Ingreso anterior" @click="irA(objVecinos.previous)">&lt;</button>
                        <span class="encabezado-acto__id">{{ strCodigo }}</span>
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.next" title="Ingreso siguiente" @click="irA(objVecinos.next)">&gt;</button>
                    </span>
                    <span class="badge" :class="isActivo ? 'badge-success' : 'badge-danger'">{{ isActivo ? 'Activo' : 'Inactivo' }}</span>
                    <span class="panel-formulario__contador">{{ <?= $nombreIngreso ?> }}</span>
                </div>
            </header>
        </section>
