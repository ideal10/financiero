<?php headerAdmin($data); ?>
    <input type="hidden" ref="strMarcado" value="<?= htmlspecialchars($data['marcado'], ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" ref="strFiltro" value="<?= htmlspecialchars($data['filtro'], ENT_QUOTES, 'UTF-8') ?>">
    <div class="d-flex flex-wrap align-items-end">
        <div class="form-control w-50">
            <label class="form-label">Código o nombre del ingreso:</label>
            <input type="search" placeholder="Código o nombre (empieza por)" v-model="strTexto" @input="buscarAlEscribir">
        </div>
        <div class="form-control" style="width: auto;">
            <label class="form-label">Convenciones:</label>
            <div class="d-flex gap-1">
                <span class="badge badge-warning">Cuenta sin asignar</span>
                <span class="badge badge-danger">Cuenta no habilitada</span>
            </div>
        </div>
        <div class="form-control" style="width: auto;">
            <label class="form-label">
                <input type="checkbox" v-model="isSoloProblemas"> Solo con problemas de parametrización
            </label>
        </div>
    </div>
    <h2 class="titulos m-0">Ingresos encontrados: {{ arrVisibles.length }}<span v-if="intConProblemas > 0" class="text-danger"> · {{ intConProblemas }} mal parametrizados (no se contabilizan completos)</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Tipo</th>
                    <th>Presupuesto</th>
                    <th>Destino/Tercero</th>
                    <th>Afecta presupuesto</th>
                    <th>Concepto</th>
                    <th class="text-nowrap">Tipo ingreso</th>
                    <th>Parametrización</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrVisibles" :key="data.code" :ref="'fila-' + data.code" class="cursor-pointer"
                    :class="{ 'fw-bold': data.code === strMarcado, 'bg-warning text-black': data.account_state === 'sin_cuenta', 'bg-danger text-white': data.account_state === 'no_habilitada' }"
                    @dblclick="isEscritura && editar(data.code)" :title="tituloFila(data)">
                    <td class="text-center">{{ data.code }}</td>
                    <td>{{ data.name }}</td>
                    <td class="text-center">{{ data.type_label }}</td>
                    <td>{{ data.budget_account }}</td>
                    <td>{{ data.destination }}</td>
                    <td class="text-center">{{ data.affects_budget }}</td>
                    <td>{{ data.concept }}</td>
                    <td class="text-center">{{ data.income_type }}</td>
                    <td class="fw-normal small">
                        <div v-for="texto in data.problems" :key="texto"><span class="badge badge-danger">Error</span> {{ texto }}</div>
                        <div v-for="texto in data.warnings" :key="texto"><span class="badge badge-warning">Aviso</span> {{ texto }}</div>
                    </td>
                </tr>
            </tbody>
        </table>
        <p v-if="isLoading && !isBuscado" class="text-center fw-normal">Cargando…</p>
        <p v-else-if="isBuscado && !isLoading && arrVisibles.length == 0" class="text-center fw-normal">No hay resultados de su búsqueda.</p>
    </div>
<?php footerAdmin($data); ?>
