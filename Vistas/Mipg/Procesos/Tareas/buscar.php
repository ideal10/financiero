<?php
/**
 * Tareas: la bandeja. Arriba, de quién son las tareas y los filtros; a la
 * izquierda la lista por urgencia y a la derecha la tarea abierta
 * (_detalle.php), que se responde ahí mismo (_responder.php). Las dos zonas
 * se desplazan por separado: "Tareas" de css/style.css.
 */
headerAdmin($data);
?>
<?php require __DIR__.'/_funcionarios.php'; ?>
    <div class="tareas-barra">
        <div class="segmentado tareas-barra__vista" role="tablist" aria-label="De quién son las tareas">
            <button type="button" role="tab" :aria-selected="esMia" :class="{ 'segmentado--activo': esMia }" @click="cambiarVista('mias')">Mis tareas ({{ objPendientes.mias }})</button>
            <button type="button" role="tab" :aria-selected="!esMia" :class="{ 'segmentado--activo': !esMia }" @click="cambiarVista('asignadas')">Asignadas por mí ({{ objPendientes.asignadas }})</button>
        </div>
        <input type="search" class="tareas-barra__texto" v-model="objBuscar.texto" aria-label="Buscar por número o descripción" placeholder="Buscar por número o descripción" @input="buscarConPausa()" @keyup.enter="getListado(1)">
        <select v-if="esMia" v-model="objBuscar.clase" aria-label="Clase de tarea" @change="getListado(1)">
            <option value="">Internas y externas</option>
            <option value="TR">Solo internas</option>
            <option value="RA">Solo externas</option>
        </select>
        <span class="tareas-barra__fechas">
            <label for="tareas-desde">Asignadas del</label>
            <input id="tareas-desde" type="date" v-model="objBuscar.fecha_inicial" @change="cambiarFechas()">
            <label for="tareas-hasta">al</label>
            <input id="tareas-hasta" type="date" v-model="objBuscar.fecha_final" @change="cambiarFechas()">
        </span>
        <button v-if="hayFiltros" type="button" class="btn btn-sm btn-primary" @click="limpiarFiltros()">Quitar filtros</button>
    </div>

    <div class="tareas-bandeja" :class="{ 'tareas-bandeja--abierta': blnVerTarea }">
        <section class="tareas-lista" aria-label="Lista de tareas">
            <div class="segmentado tareas-lista__estado" role="tablist" aria-label="Estado de las tareas">
                <button type="button" role="tab" :aria-selected="!blnTerminadas" :class="{ 'segmentado--activo': !blnTerminadas }" @click="cambiarEstado(false)">Pendientes</button>
                <button type="button" role="tab" :aria-selected="blnTerminadas" :class="{ 'segmentado--activo': blnTerminadas }" @click="cambiarEstado(true)">Terminadas</button>
            </div>
            <div class="tareas-lista__cuerpo" ref="lista">
                <div v-for="grupo in grupos" :key="grupo.codigo">
                    <h3 v-if="grupo.titulo" class="tareas-lista__grupo" :class="'tareas-lista__grupo--' + grupo.codigo">{{ grupo.titulo }} <span>{{ grupo.filas.length }}</span></h3>
                    <ul>
                        <li v-for="fila in grupo.filas" :key="fila.code">
                            <button type="button" class="tareas-fila" :class="['tareas-fila--' + fila.light, { 'tareas-fila--activa': fila.code === intAbierta }]" :aria-current="fila.code === intAbierta" @click="abrir(fila.code)">
                                <span class="tareas-fila__titulo">{{ fila.title || 'Sin descripción' }}</span>
                                <span class="tareas-fila__persona">{{ fila.person || 'Sin funcionario' }}</span>
                                <span v-if="fila.holder" class="tareas-fila__persona" title="La tiene por su cargo">A nombre de {{ fila.holder }}</span>
                                <span class="tareas-fila__datos">
                                    <strong>{{ fila.progress || fila.expects }}</strong>
                                    <span v-if="fila.external" title="Radicada por un ciudadano">Externa</span>
                                    <span>{{ blnTerminadas ? fila.status_label : fila.due_label }}</span>
                                </span>
                            </button>
                        </li>
                    </ul>
                </div>
                <div v-if="blnCargado && !arrFilas.length" class="panel-formulario__vacio">
                    <strong>{{ hayFiltros ? 'Ninguna tarea coincide' : (blnTerminadas ? 'No hay tareas terminadas' : 'No hay nada pendiente') }}</strong>
                    <span v-if="hayFiltros">Cambie o quite los filtros.</span>
                    <span v-else-if="!blnTerminadas">{{ esMia ? 'Aquí aparecen las tareas que le asignen a usted o a su cargo.' : 'Aquí aparecen las tareas internas que usted asigne.' }}</span>
                </div>
            </div>
            <div v-if="intPaginas > 1" class="tareas-lista__paginas">
                <button v-if="intPagina > 1" type="button" class="btn btn-sm btn-primary" @click="getListado(intPagina - 1)">Anterior</button>
                <span>Página {{ intPagina }} de {{ intPaginas }}</span>
                <button v-if="intPagina < intPaginas" type="button" class="btn btn-sm btn-primary" @click="getListado(intPagina + 1)">Siguiente</button>
            </div>
        </section>

        <section class="tareas-detalle" ref="detalle" aria-label="Tarea abierta">
            <button type="button" class="btn btn-sm btn-primary tareas-detalle__volver" @click="blnVerTarea = false">‹ Volver a la lista</button>
<?php require __DIR__.'/_detalle.php'; ?>
            <div v-else class="panel-formulario__vacio tareas-detalle__vacio">
                <strong>{{ strError || 'Ninguna tarea abierta' }}</strong>
                <span v-if="!strError">Escoja una de la lista para verla y responderla aquí.</span>
            </div>
        </section>
    </div>
<?php footerAdmin($data); ?>
