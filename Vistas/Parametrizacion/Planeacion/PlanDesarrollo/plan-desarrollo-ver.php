<?php headerAdmin($data); ?>
<div class="nav-tabs bg-white p-1 mb-2">
    <div class="nav-item" :class="tabActiva === 'edicion' ? 'active' : ''" @click="tabActiva = 'edicion'">Edición del PDT</div>
    <div class="nav-item" :class="tabActiva === 'resumen' ? 'active' : ''" @click="tabActiva = 'resumen'">Resumen ejecutivo</div>
    <div class="nav-item" :class="tabActiva === 'lineas' ? 'active' : ''" @click="tabActiva = 'lineas'">Líneas estratégicas ({{resumen.totales.lineas}})</div>
    <div class="nav-item" :class="tabActiva === 'indicativo' ? 'active' : ''" @click="tabActiva = 'indicativo'">Planes indicativos ({{resumen.totales.planes_indicativos}})</div>
    <div class="nav-item" :class="tabActiva === 'proyectos' ? 'active' : ''" @click="tabActiva = 'proyectos'">Banco de proyectos ({{resumen.totales.proyectos}})</div>
</div>

<!-- Tab 1: Edición -->
<div v-show="tabActiva === 'edicion'">
    <p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios. Modifique los datos y haga clic en Guardar.</p>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0">Consecutivo:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')" title="Anterior">&lt;</button>
                <input type="text" class="text-center" v-model="intConsecutivo" @change="nextItem()">
                <button type="button" class="btn btn-primary" @click="nextItem('next')" title="Siguiente">&gt;</button>
            </div>
        </div>
        <div class="form-control w-25">
            <label class="form-label m-0">Estado:</label>
            <div>
                <span :class="strEstado === 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                    {{ strEstado === 'S' ? 'Activo' : 'Inactivo' }}
                </span>
            </div>
        </div>
        <div class="form-control">
            <label class="form-label m-0" for="nombrePdt">Nombre del PDT <span class="text-danger fw-bolder">*</span>:</label>
            <input id="nombrePdt" type="text" v-model="namePdt">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.nombre_pdt" :key="index">{{err}}</li></ul>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="representante">Nombre del mandatario electo <span class="text-danger fw-bolder">*</span>:</label>
            <input id="representante" type="text" v-model="representante">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.representante" :key="index">{{err}}</li></ul>
        </div>
        <div class="form-control w-50">
            <label class="form-label m-0" for="periodoGobierno">Periodo de gobierno <span class="text-danger fw-bolder">*</span>:</label>
            <select id="periodoGobierno" v-model="periodo">
                <option value="">Seleccione</option>
                <option v-for="(p, index) in periodos" :key="p.id" :value="p.id">{{p.vigencia_inicial}} - {{p.vigencia_final}}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.periodo" :key="index">{{err}}</li></ul>
        </div>
        <div class="form-control w-25">
            <label class="form-label m-0" for="fechaIni">Fecha de inicio <span class="text-danger fw-bolder">*</span>:</label>
            <input id="fechaIni" type="date" v-model="fechaIni" class="text-center">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.fecha_inicio" :key="index">{{err}}</li></ul>
        </div>
        <div class="form-control w-25">
            <label class="form-label m-0" for="fechaFin">Fecha de fin <span class="text-danger fw-bolder">*</span>:</label>
            <input id="fechaFin" type="date" v-model="fechaFin" class="text-center">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.fecha_final" :key="index">{{err}}</li></ul>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="visionPdt">Visión <span class="text-danger fw-bolder">*</span>:</label>
            <textarea id="visionPdt" rows="4" v-model="vision"></textarea>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.vision" :key="index">{{err}}</li></ul>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="objetivoInput">Objetivos <span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex gap-2">
                <input id="objetivoInput" type="text" v-model="txtObjetivo" @keyup.enter="addObjetivo()" placeholder="Digite un objetivo y haga clic en Agregar">
                <app-button color="primary" @click="addObjetivo()">Agregar</app-button>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.objetivos" :key="index">{{err}}</li></ul>
        </div>
    </div>

    <div class="table-responsive mt-2">
        <table class="table table-hover fw-normal">
            <thead>
                <tr>
                    <th class="text-center" style="width:60px;">#</th>
                    <th>Objetivo</th>
                    <th class="text-center" style="width:90px;">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="objetivos.length === 0">
                    <td colspan="3" class="text-center">No hay objetivos registrados.</td>
                </tr>
                <tr v-for="(obj, index) in objetivos" :key="index">
                    <td class="text-center">{{index + 1}}</td>
                    <td>{{obj}}</td>
                    <td class="text-center">
                        <app-button btn="eliminar" @click="delObjetivo(index)" title="Quitar objetivo"></app-button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Tab 2: Resumen ejecutivo real -->
<div v-show="tabActiva === 'resumen'">
    <h2 class="titulos m-0">{{namePdt}} ({{strPeriodoTexto}})</h2>
    <div class="d-flex mt-2">
        <div class="form-control">
            <label class="form-label m-0">Mandatario:</label>
            <input type="text" :value="representante" disabled>
        </div>
        <div class="form-control w-25">
            <label class="form-label m-0">Periodo:</label>
            <input type="text" :value="strPeriodoTexto" class="text-center" disabled>
        </div>
        <div class="form-control w-25">
            <label class="form-label m-0">Vigencia del plan:</label>
            <input type="text" :value="formatFecha(fechaIni) + ' a ' + formatFecha(fechaFin)" class="text-center" disabled>
        </div>
    </div>

    <div class="table-responsive mt-2">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Líneas estratégicas</th>
                    <th>Planes indicativos</th>
                    <th>Indicadores</th>
                    <th>Metas</th>
                    <th>Proyectos en banco</th>
                    <th>Proyectos inscritos</th>
                    <th>Presupuesto en banco</th>
                </tr>
            </thead>
            <tbody>
                <tr class="text-center fw-bold">
                    <td>{{resumen.totales.lineas}}</td>
                    <td>{{resumen.totales.planes_indicativos}}</td>
                    <td>{{resumen.totales.indicadores}}</td>
                    <td>{{resumen.totales.metas}}</td>
                    <td>{{resumen.totales.proyectos}}</td>
                    <td>{{resumen.totales.proyectos_inscritos}}</td>
                    <td class="text-right">{{formatMoney(resumen.totales.presupuesto_proyectos)}}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Tab 3: Líneas estratégicas reales -->
<div v-show="tabActiva === 'lineas'">
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Color</th>
                    <th class="text-left">Línea estratégica</th>
                    <th class="text-left">Descripción</th>
                    <th>Prioridad</th>
                    <th>Planes indicativos</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="resumen.lineas.length === 0">
                    <td colspan="6" class="text-center">No hay líneas estratégicas asociadas a este PDT.</td>
                </tr>
                <tr v-for="(linea,index) in resumen.lineas" :key="linea.id" class="text-center">
                    <td>LE-{{linea.id}}</td>
                    <td><span style="display:inline-block;width:14px;height:14px;border-radius:50%;" :style="{backgroundColor: linea.color_representativo}"></span></td>
                    <td class="text-left">{{linea.nombre}}</td>
                    <td class="text-left">{{linea.descripcion}}</td>
                    <td>{{linea.prioridad}}</td>
                    <td>{{linea.total_planes_indicativos}}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Tab 4: Planes indicativos reales -->
<div v-show="tabActiva === 'indicativo'">
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th class="text-left">Sector</th>
                    <th class="text-left">Programa</th>
                    <th>Indicadores</th>
                    <th>Metas</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="resumen.planes_indicativos.length === 0">
                    <td colspan="5" class="text-center">No hay planes indicativos asociados a este PDT.</td>
                </tr>
                <tr v-for="(pi,index) in resumen.planes_indicativos" :key="pi.id" class="text-center">
                    <td>{{pi.id}}</td>
                    <td class="text-left">{{pi.sector}} - {{pi.nombre_sector}}</td>
                    <td class="text-left">{{pi.programa}} - {{pi.nombre_programa}}</td>
                    <td>{{pi.total_indicadores}}</td>
                    <td>{{pi.total_metas}}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Tab 5: Banco de proyectos real -->
<div v-show="tabActiva === 'proyectos'">
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>BPIN</th>
                    <th class="text-left">Nombre del proyecto</th>
                    <th>Estado proyecto</th>
                    <th>Inscripción</th>
                    <th class="text-right">Valor financiado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="resumen.proyectos.length === 0">
                    <td colspan="6" class="text-center">No hay proyectos registrados en el banco para este PDT.</td>
                </tr>
                <tr v-for="(proy,index) in resumen.proyectos" :key="proy.id" class="text-center">
                    <td>{{proy.id}}</td>
                    <td>{{proy.bpin}}</td>
                    <td class="text-left">{{proy.objeto}}</td>
                    <td>{{proy.estado_proyecto}}</td>
                    <td>
                        <span :class="proy.inscrito == 1 ? 'badge-success' : 'badge-danger'" class="badge">
                            {{ proy.inscrito == 1 ? 'Inscrito' : 'No inscrito' }}
                        </span>
                    </td>
                    <td class="text-right">{{formatMoney(proy.valor_total)}}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data); ?>
