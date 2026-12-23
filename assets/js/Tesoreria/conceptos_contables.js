/**
 * <conceptos-contables>: el panel que muestra las cuentas parametrizadas en
 * los conceptos contables escogidos y lleva a donde se crean y se modifican.
 * Lo usan Recaudo Impuestos, Venta de bienes y servicios y Retenciones Pagos.
 * Los datos vienen de ConceptoContable (modules/Tesoreria/Parametrizacion);
 * la función `consultar` y la recarga de la lista están en ingreso_comun.js.
 *
 * Las páginas de los conceptos se abren en otra pestaña. Al volver, el panel
 * lee todo otra vez y emite `actualizar` para que la pantalla recargue su lista.
 */
export const ConceptosContables = {
    props: {
        /** [{ tipo, codigo }], sin repetir. */
        conceptos: { type: Array, required: true },
        /** Los tipos de concepto que lleva lo que se está escribiendo. */
        tipos: { type: Array, required: true },
        /** `programacion` de datos-iniciales: puede_modificar, menu y tipos. */
        programacion: { type: Object, required: true },
        /** (tipo, codigo) => Promise de la respuesta de `concepto`. */
        consultar: { type: Function, required: true },
    },
    emits: ["actualizar"],
    data() {
        return { objDetalles: {}, isAbierto: false };
    },
    computed: {
        tarjetas() {
            return this.conceptos.map(({ tipo, codigo }) => ({ tipo, codigo, clave: this.clave(tipo, codigo), ...this.objDetalles[this.clave(tipo, codigo)] }));
        },
    },
    watch: {
        conceptos: {
            immediate: true,
            handler() {
                this.cargar();
            },
        },
    },
    mounted() {
        window.addEventListener("focus", this.alVolver);
    },
    unmounted() {
        window.removeEventListener("focus", this.alVolver);
    },
    methods: {
        clave: (tipo, codigo) => tipo + "|" + codigo,

        cargar() {
            this.conceptos.filter(({ tipo, codigo }) => !this.objDetalles[this.clave(tipo, codigo)]).forEach(({ tipo, codigo }) => this.leer(tipo, codigo));
        },

        async leer(tipo, codigo) {
            const clave = this.clave(tipo, codigo);
            this.objDetalles[clave] ??= { estado: "cargando" };
            const objData = await this.consultar(tipo, codigo);
            if (!objData.status) {
                this.objDetalles[clave] = { estado: "error", mensaje: objData.msg };
            } else {
                this.objDetalles[clave] = objData.concepto ? { estado: "listo", concepto: objData.concepto } : { estado: "no-existe" };
            }
        },

        alVolver() {
            if (!this.isAbierto) {
                return;
            }
            this.isAbierto = false;
            // Lo que ya no se ve se lee cuando se vuelva a escoger.
            const visibles = new Set(this.conceptos.map(({ tipo, codigo }) => this.clave(tipo, codigo)));
            Object.keys(this.objDetalles).filter((clave) => !visibles.has(clave)).forEach((clave) => delete this.objDetalles[clave]);
            this.conceptos.forEach(({ tipo, codigo }) => this.leer(tipo, codigo));
            this.$emit("actualizar");
        },

        abrir(ruta) {
            this.isAbierto = true;
            window.open(base_url + "/" + ruta, "_blank", "noopener");
        },

        editar(tipo, codigo) {
            this.abrir(this.programacion.tipos[tipo].edit + encodeURIComponent(codigo));
        },

        lados(cuentas) {
            return [["debit", "Débito"], ["credit", "Crédito"]]
                .map(([lado, nombre]) => ({ lado, nombre, cuentas: cuentas.filter((cuenta) => cuenta.side === lado) }))
                .filter(({ cuentas }) => cuentas.length > 0);
        },

        fecha: (fecha) => fecha.split("-").reverse().join("/"),
    },
    template: `
        <section class="panel-formulario" aria-live="polite">
            <header class="panel-formulario__encabezado">
                <h2>Cuentas de los conceptos <span v-if="tarjetas.length" class="panel-formulario__contador">{{ tarjetas.length }}</span></h2>
            </header>
            <p v-if="!tarjetas.length" class="panel-formulario__vacio">Escoja un concepto contable y aquí verá las cuentas que tiene parametrizadas.</p>
            <div v-else class="concepto-contable__lista">
                <article v-for="tarjeta in tarjetas" :key="tarjeta.clave" class="concepto-contable">
                    <header class="concepto-contable__encabezado">
                        <div>
                            <span class="selector-catalogo__etiqueta">{{ programacion.tipos[tarjeta.tipo].name }}</span>
                            <div><strong>{{ tarjeta.codigo }}</strong> {{ tarjeta.concepto?.name }}</div>
                            <div class="celda-secundaria">{{ programacion.tipos[tarjeta.tipo].purpose }}</div>
                        </div>
                        <button v-if="programacion.puede_modificar && tarjeta.concepto" type="button" class="btn btn-white btn-sm" title="Abre el concepto en otra pestaña, sin perder lo que lleva aquí" @click="editar(tarjeta.tipo, tarjeta.codigo)">Modificar</button>
                    </header>
                    <p v-if="!tarjeta.estado || tarjeta.estado === 'cargando'" class="celda-secundaria">Cargando…</p>
                    <p v-else-if="tarjeta.estado === 'error'" class="nota-ayuda nota-ayuda--alerta">{{ tarjeta.mensaje }}</p>
                    <p v-else-if="tarjeta.estado === 'no-existe'" class="nota-ayuda nota-ayuda--alerta">Este concepto ya no existe. Escoja otro.</p>
                    <template v-else>
                        <p v-if="!tarjeta.concepto.current.length" class="nota-ayuda nota-ayuda--alerta">No tiene cuentas vigentes hoy: lo que lo use no se podrá contabilizar bien.</p>
                        <div v-else class="concepto-contable__lados">
                            <div v-for="grupo in lados(tarjeta.concepto.current)" :key="grupo.lado">
                                <span class="badge" :class="grupo.lado === 'debit' ? 'badge-primary' : 'badge-success'">{{ grupo.nombre }}</span>
                                <div v-for="(cuenta, index) in grupo.cuentas" :key="index" class="concepto-contable__cuenta">
                                    <strong>{{ cuenta.account }}</strong>
                                    <div v-if="cuenta.exists">{{ cuenta.name }}</div>
                                    <div v-else class="text-danger">No está en el plan de cuentas</div>
                                    <div class="celda-secundaria">Centro de costo {{ cuenta.cost_center }}{{ cuenta.cost_center_name ? ' - ' + cuenta.cost_center_name : '' }}</div>
                                    <div class="celda-secundaria">Desde el {{ fecha(cuenta.starts_on) }}</div>
                                </div>
                            </div>
                        </div>
                        <details v-if="tarjeta.concepto.others.length" class="concepto-contable__otras">
                            <summary>Otras fechas ({{ tarjeta.concepto.others.length }})</summary>
                            <div v-for="(cuenta, index) in tarjeta.concepto.others" :key="index" class="celda-secundaria">
                                {{ cuenta.upcoming ? 'Empezará el' : 'Desde el' }} {{ fecha(cuenta.starts_on) }} · {{ cuenta.side === 'debit' ? 'Débito' : 'Crédito' }} · CC {{ cuenta.cost_center }} · <strong>{{ cuenta.account }}</strong> {{ cuenta.name }}
                            </div>
                        </details>
                    </template>
                </article>
            </div>
            <p class="nota-ayuda">
                <strong>¿No encuentra el concepto o le falta una cuenta?</strong>
                <template v-if="programacion.puede_modificar"> Puede crearlo o modificarlo sin perder lo que lleva aquí: se abre en otra pestaña y, al volver, esta lista se actualiza.</template>
                <template v-else> Pídale a quien administra la contabilidad que lo cree o lo modifique.</template>
                Está en {{ programacion.menu }}.
            </p>
            <div v-if="programacion.puede_modificar">
                <button v-for="tipo in tipos" :key="tipo" type="button" class="btn btn-white btn-sm me-1" @click="abrir(programacion.tipos[tipo].create)">Crear {{ programacion.tipos[tipo].name.replace('Concepto', 'concepto') }}</button>
            </div>
        </section>`,
};
