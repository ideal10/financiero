<?php
/**
 * Plan de desarrollo > Ver: el código con sus vecinos y el estado, el formulario y
 * dónde se usa (_formulario.php).
 */
headerAdmin($data);
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? 'El periodo no se cambia si ya hay planes indicativos o proyectos. Las pestañas muestran lo que ya tiene cargado.' : 'Solo puede consultar el plan de desarrollo.' ?></p>
<?php if ($data['editable']) { ?>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } ?>
        </div>
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.anterior" title="Anterior" @click="irA(objVecinos.anterior)">&lt;</button>
                        <input type="text" class="cdp-ver__numero" v-model="strNumero" inputmode="numeric" aria-label="Código del registro" title="Escriba otro código y pulse Enter para abrirlo" @change="irAlNumero()">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.siguiente" title="Siguiente" @click="irA(objVecinos.siguiente)">&gt;</button>
                    </span>
                    <span class="badge" :class="objGuardado.estado === 'S' ? 'badge-success' : 'badge-danger'">{{ objGuardado.estado === 'S' ? 'Activo' : 'Inactivo' }}</span>
                    <span class="panel-formulario__contador">{{ objGuardado.nombre }}</span>
                </div>
            </header>
        </section>
        <section class="panel-formulario">
            <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Qué ver del plan de desarrollo">
                <button v-for="(nombre, clave) in pestanas" :key="clave" type="button" role="radio" class="opciones-tarjeta__opcion"
                    :class="{ 'opciones-tarjeta__opcion--activa': strTab === clave }" :aria-checked="strTab === clave" @click="strTab = clave"><strong>{{ nombre }}</strong></button>
            </div>
        </section>
        <div v-if="strTab === 'datos'" class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
        <div v-if="strTab === 'lineas'" class="table-responsive">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th style="width: 1%">Código</th>
                        <th>Línea estratégica</th>
                        <th>Descripción</th>
                        <th style="width: 1%">Prioridad</th>
                        <th class="text-nowrap" style="width: 1%">Planes indicativos</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="fila in usos.lineas" :key="fila.id">
                        <td class="text-center text-nowrap"><a :href="'<?= URL ?>/parametrizacion/planeacion/lineas-estrategicas/ver/' + fila.id">LE-{{ fila.id }}</a></td>
                        <td><span class="badge" :style="{ backgroundColor: fila.color }" :title="fila.color">&nbsp;&nbsp;</span> {{ fila.nombre }}</td>
                        <td>{{ fila.descripcion }}</td>
                        <td class="text-center">{{ fila.prioridad }}</td>
                        <td class="text-center">{{ fila.planes_indicativos }}</td>
                    </tr>
                    <tr v-if="usos.lineas.length === 0">
                        <td colspan="5" class="text-center">El plan todavía no tiene líneas estratégicas.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-if="strTab === 'indicativos'" class="table-responsive">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th style="width: 1%">Código</th>
                        <th>Sector</th>
                        <th>Programa</th>
                        <th style="width: 1%">Indicadores</th>
                        <th style="width: 1%">Metas</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="fila in usos.planes_indicativos" :key="fila.id">
                        <td class="text-center"><a :href="'<?= URL ?>/planeacion/procesos/plan-indicativo/ver/' + fila.id">{{ fila.id }}</a></td>
                        <td>{{ fila.sector }}</td>
                        <td>{{ fila.programa }}</td>
                        <td class="text-center">{{ fila.indicadores }}</td>
                        <td class="text-center">{{ fila.metas }}</td>
                    </tr>
                    <tr v-if="usos.planes_indicativos.length === 0">
                        <td colspan="5" class="text-center">El plan todavía no tiene planes indicativos.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-if="strTab === 'proyectos'" class="table-responsive">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th style="width: 1%">Código</th>
                        <th style="width: 1%">BPIN</th>
                        <th>Proyecto</th>
                        <th class="text-nowrap" style="width: 1%">Estado del proyecto</th>
                        <th style="width: 1%">Inscripción</th>
                        <th class="text-right" style="width: 1%">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="fila in usos.proyectos" :key="fila.id">
                        <td class="text-center"><a :href="'<?= URL ?>/planeacion/procesos/banco-proyectos/ver/' + fila.id">{{ fila.id }}</a></td>
                        <td class="text-nowrap">{{ fila.bpin }}</td>
                        <td>{{ fila.nombre }}</td>
                        <td class="text-center">{{ fila.estado }}</td>
                        <td class="text-center"><span class="badge" :class="fila.inscrito ? 'badge-success' : 'badge-danger'">{{ fila.inscrito ? 'Inscrito' : 'No inscrito' }}</span></td>
                        <td class="text-right text-nowrap">{{ dinero(fila.valor) }}</td>
                    </tr>
                    <tr v-if="usos.proyectos.length === 0">
                        <td colspan="6" class="text-center">El plan todavía no tiene proyectos en el banco.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </template>
<?php footerAdmin($data); ?>
