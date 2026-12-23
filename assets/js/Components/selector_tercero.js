/**
 * El campo para escoger un tercero y su ventana de búsqueda, iguales en todas
 * las pantallas. Se escoge con un clic; Enter escoge el del documento exacto o
 * el único que queda. Las palabras se buscan en cualquier orden.
 *
 * url responde el POST de keyword y person (1 jurídica, 2 natural, vacío
 * todas) con lo que da Modules\Contabilidad\TerceroSearch::find(). @elegir
 * trae el tercero; con quitable se puede dejar vacío y @quitar lo avisa.
 *
 *     <selector-tercero requerido :documento="doc" :nombre="nombre" :url="urlTerceros" @elegir="elegirTercero"></selector-tercero>
 */
const ESPERA_ESCRIBIR = 300;

/** Sin pasar por fetch, para que cargando.js no tape la ventana en cada búsqueda. */
const consultar = (url, datos) => new Promise((resolve) => {
    const fallo = { status: false, msg: "No se pudieron buscar los terceros. Intente de nuevo." };
    const formData = new FormData();
    Object.entries(datos).forEach(([nombre, valor]) => formData.append(nombre, valor));
    const peticion = new XMLHttpRequest();
    peticion.open("POST", url);
    peticion.responseType = "json";
    peticion.onload = () => resolve(peticion.response?.status === undefined ? fallo : peticion.response);
    peticion.onerror = () => resolve(fallo);
    peticion.send(formData);
});

export const SelectorTercero = {
    props: {
        url: { type: String, required: true },
        documento: { type: String, default: "" },
        nombre: { type: String, default: "" },
        etiqueta: { type: String, default: "Tercero" },
        requerido: { type: Boolean, default: false },
        bloqueado: { type: Boolean, default: false },
        quitable: { type: Boolean, default: false },
    },
    emits: ["elegir", "quitar"],
    data: () => ({ isAbierto: false, isBuscando: false, strTexto: "", strPersona: "", strError: "", arrTerceros: [], intTotal: 0, intPeticion: 0 }),
    beforeUnmount() {
        clearTimeout(this.intEspera);
    },
    methods: {
        abrir() {
            if (this.bloqueado) {
                return;
            }
            this.isAbierto = true;
            this.arrTerceros = [];
            this.limpiar();
            this.$nextTick(() => this.$refs.texto?.focus());
        },
        cerrar() {
            clearTimeout(this.intEspera);
            this.intPeticion++;
            this.isAbierto = false;
            this.$refs.campo.focus();
        },
        limpiar() {
            this.strTexto = "";
            this.strPersona = "";
            this.buscar();
        },
        escribir() {
            clearTimeout(this.intEspera);
            this.intEspera = setTimeout(() => this.buscar(), ESPERA_ESCRIBIR);
        },
        /** Si es la última búsqueda pedida, muestra lo que encontró y devuelve true. */
        async buscar() {
            clearTimeout(this.intEspera);
            const peticion = ++this.intPeticion;
            this.isBuscando = true;
            const objData = await consultar(this.url, { keyword: this.strTexto, person: this.strPersona });
            if (peticion !== this.intPeticion) {
                return false;
            }
            this.isBuscando = false;
            this.strError = objData.status ? "" : objData.msg;
            this.arrTerceros = objData.status ? objData.data : [];
            this.intTotal = objData.status ? objData.total : 0;
            return true;
        },
        async elegirConEnter() {
            const documento = this.strTexto.trim();
            if (documento === "" || !(await this.buscar())) {
                return;
            }
            if (this.arrTerceros.length === 1 || this.arrTerceros[0]?.document === documento) {
                this.elegir(this.arrTerceros[0]);
            }
        },
        elegir(tercero) {
            this.cerrar();
            this.$emit("elegir", tercero);
        },
        quitar() {
            this.cerrar();
            this.$emit("quitar");
        },
    },
    template: `
<div ref="campo" class="selector-catalogo" :class="{ 'selector-catalogo--elegido': documento, 'selector-catalogo--bloqueado': bloqueado }" role="button" tabindex="0"
    :aria-disabled="bloqueado" @click="abrir()" @keydown.enter.prevent="abrir()" @keydown.space.prevent="abrir()">
    <span class="selector-catalogo__etiqueta">{{ etiqueta }}<span v-if="requerido" class="text-danger">*</span></span>
    <span v-if="documento" class="selector-catalogo__valor" :title="documento + ' ' + nombre"><strong>{{ documento }}</strong>{{ nombre }}</span>
    <span v-else class="selector-catalogo__vacio">{{ bloqueado ? 'Sin registrar' : 'Clic para buscar el tercero' }}</span>
    <Teleport to="body">
        <div v-if="isAbierto" class="modal" style="display: flex;" @keydown.esc="cerrar()">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ etiqueta === 'Tercero' ? 'Terceros' : 'Terceros · ' + etiqueta }}</h5>
                        <button type="button" class="btn btn-close" aria-label="Cerrar" @click="cerrar()"><div></div><div></div></button>
                    </div>
                    <div class="modal-body">
                        <div class="formulario-fila">
                            <div class="form-control campo-xl">
                                <label class="form-label" for="selector-tercero-texto">Buscar</label>
                                <input id="selector-tercero-texto" ref="texto" type="search" autocomplete="off" placeholder="Documento, nombres o razón social, en cualquier orden" v-model="strTexto" @input="escribir()" @keydown.enter.prevent="elegirConEnter()">
                            </div>
                            <div class="form-control campo-md">
                                <label class="form-label" for="selector-tercero-persona">Tipo de persona</label>
                                <select id="selector-tercero-persona" v-model="strPersona" @change="buscar()">
                                    <option value="">Todas</option>
                                    <option value="1">Jurídica</option>
                                    <option value="2">Natural</option>
                                </select>
                            </div>
                        </div>
                        <div class="resumen-busqueda">
                            <span>Resultados: <strong>{{ intTotal }}</strong><template v-if="intTotal > arrTerceros.length"> · se muestran {{ arrTerceros.length }}, precise la búsqueda</template> · clic en una fila para escoger el tercero</span>
                            <span>
                                <button v-if="strTexto || strPersona" type="button" class="btn btn-primary btn-sm" @click="limpiar()">Limpiar filtros</button>
                                <button v-if="quitable && documento" type="button" class="btn btn-white btn-sm" title="Deja el campo vacío" @click="quitar()">Quitar el elegido</button>
                            </span>
                        </div>
                        <div class="overflow-auto max-vh-50 overflow-x-hidden">
                            <table class="table table-hover fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th style="width: 1%">Documento</th>
                                        <th>Tercero</th>
                                        <th style="width: 1%">Persona</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="tercero in arrTerceros" :key="tercero.document" class="cursor-pointer" :class="{ 'fila-seleccionada': tercero.document === documento }" title="Clic para escoger el tercero" @click="elegir(tercero)">
                                        <td class="text-nowrap"><div class="fw-bold">{{ tercero.document }}</div><div class="celda-secundaria text-nowrap">{{ tercero.document_type }}</div></td>
                                        <td>{{ tercero.name }} <span v-if="tercero.document === documento" class="badge badge-success">Elegido</span><div class="celda-secundaria">{{ tercero.contact }}</div></td>
                                        <td class="text-center">{{ tercero.person || '—' }}</td>
                                    </tr>
                                    <tr v-if="!arrTerceros.length">
                                        <td colspan="3" class="text-center" :class="{ 'text-danger': !isBuscando && strError }">{{ isBuscando ? 'Buscando…' : strError || 'No hay terceros activos que coincidan con la búsqueda.' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</div>`,
};
