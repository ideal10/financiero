/**
 * Presupuesto > Reportes > Auxiliar por comprobante. Los datos, el PDF y el
 * Excel vienen de
 * app/Http/Controllers/Presupuesto/Reportes/Detalle/AuxiliarComprobantesController.php
 * (ver docs/es/presupuesto/auxiliar-comprobantes.md). Las ejecuciones de gastos e
 * inversión abren esta pantalla con los parámetros de la legacy
 * (`tipo_comprobante`, `fechaIni`, `fechaFin`, `seccion_presupuestal`,
 * `medio_pago`, `vigencia_gasto`, `fuente`, `cuenta_f`, `bpim_inv`,
 * `programatico_inv`); genera al cargar.
 */
const URL_AUXILIAR = "presupuesto/reportes/auxiliar/comprobantes/";

const TIPOS = { disponibilidad: "Disponibilidades", compromiso: "Compromisos", obligacion: "Obligaciones", egreso: "Egresos" };

/** Las pantallas que abren cada documento de la cadena. */
const ENLACES = {
    cdp: (numero, vigencia) => `presupuesto/procesos/cdp/ver/${numero}?vigencia=${vigencia}`,
    rp: (numero, vigencia) => `presupuesto/procesos/registro-presupuestal/ver/${numero}?vigencia=${vigencia}`,
    orden: (numero) => `teso-egresoverccpet.php?idop=${numero}`,
    nomina: (numero) => `hum-liquidarnominamirar.php?idnomi=${numero}`,
    egreso: (numero) => `tesoreria/pagos/egresos/ver/${numero}`,
    egreso_nomina: (numero) => `teso-pagonominaver.php?idegre=${numero}`,
};

/** El documento que es el número de la fila, según el tipo de comprobante. */
const DOCUMENTO_DE = {
    disponibilidad: { documento: "cdp", nomina: "cdp" },
    compromiso: { documento: "rp", nomina: "rp" },
    obligacion: { documento: "orden", nomina: "nomina" },
    egreso: { documento: "egreso", nomina: "egreso_nomina" },
};

/** Los parámetros que lee FiltrosComprobantes::desde(). */
const PARAMETROS = ["tipo_comprobante", "fechaIni", "fechaFin", "seccion_presupuestal", "medio_pago", "vigencia_gasto", "fuente", "cuenta_f", "bpim_inv", "programatico_inv"];

const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono == "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

/** `dd/mm/aaaa` (la de los enlaces) o `aaaa-mm-dd`, como `aaaa-mm-dd`. */
const fechaIso = (valor) => {
    const partes = String(valor || "").split("/");
    return partes.length == 3 ? `${partes[2]}-${partes[1]}-${partes[0]}` : String(valor || "");
};

const app = {
    components: {
        /** Los números de un documento de la cadena, cada uno un enlace. */
        enlaces: {
            props: { numeros: { type: Array, default: () => [] } },
            emits: ["abrir"],
            template: `<span class="auxiliar-comprobantes__enlaces"><a v-for="numero in numeros" :key="numero" href="#" @click.prevent="$emit('abrir', numero)">{{ numero }}</a></span>`,
        },
    },
    data() {
        return {
            tipos: TIPOS,
            objFiltros: Object.fromEntries(PARAMETROS.map((clave) => [clave, ""])),
            blnPorCuenta: false,
            objErrores: {},
            arrComprobantes: [],
            arrResumen: [],
            objGenerado: null,
            strTitulo: "",
            strRubro: "",
            strClasificadores: "",
            strRango: "",
            strBuscar: "",
            blnCargando: false,
            blnGenerado: false,
        };
    },
    computed: {
        filasVisibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            if (!texto) {
                return this.arrComprobantes;
            }
            return this.arrComprobantes.filter((fila) =>
                [fila.numero, fila.objeto, fila.cuenta, fila.cpc, ...fila.cdps, ...fila.rps, ...fila.obligaciones, ...fila.nominas, ...fila.egresos, ...fila.egresos_nomina]
                    .join(" ").toLowerCase().includes(texto));
        },
    },
    async mounted() {
        const parametros = new URLSearchParams(window.location.search);
        PARAMETROS.forEach((clave) => (this.objFiltros[clave] = parametros.get(clave) || ""));
        this.objFiltros.fechaIni = fechaIso(this.objFiltros.fechaIni);
        this.objFiltros.fechaFin = fechaIso(this.objFiltros.fechaFin);
        if (!TIPOS[this.objFiltros.tipo_comprobante]) {
            this.objFiltros.tipo_comprobante = "disponibilidad";
        }
        this.blnPorCuenta = ["1", "true", "checked"].includes(parametros.get("por_cuenta") || "");
        await this.generar();
    },
    methods: {
        formato(valor) {
            return Number(valor || 0).toLocaleString("es-CO", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        totalVisible(campo) {
            return this.filasVisibles.reduce((total, fila) => total + Number(fila[campo] || 0), 0);
        },
        datosFiltros() {
            return { ...this.objFiltros, por_cuenta: this.blnPorCuenta ? "1" : "0" };
        },
        async generar() {
            this.objErrores = {};
            const datos = this.datosFiltros();
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
            this.blnCargando = true;
            let respuesta;
            try {
                respuesta = await (await fetch(base_url + "/" + URL_AUXILIAR + "datos", { method: "POST", body: formData })).json();
            } catch (error) {
                respuesta = { status: false, msg: "No se pudo comunicar con el servidor." };
            }
            this.blnCargando = false;
            if (!respuesta.status) {
                this.objErrores = respuesta.errores || {};
                alerta(Object.values(respuesta.errores || {})[0]?.[0] || respuesta.msg);
                return;
            }
            this.arrComprobantes = respuesta.comprobantes;
            this.arrResumen = respuesta.resumen;
            this.strTitulo = respuesta.titulo;
            this.strRubro = respuesta.rubro;
            this.strClasificadores = respuesta.clasificadores;
            this.strRango = respuesta.rango;
            this.objGenerado = respuesta.filtros;
            this.blnGenerado = true;
        },
        elegirTipo(tipo) {
            this.objFiltros.tipo_comprobante = tipo;
            this.generar();
        },
        exportar(formato) {
            if (!this.objGenerado) {
                alerta("Genere el auxiliar antes de exportarlo.");
                return;
            }
            window.open(base_url + "/" + URL_AUXILIAR + formato + "?" + new URLSearchParams(this.objGenerado).toString(), "_blank");
        },
        abrir(documento, numero, vigencia = "") {
            window.open(base_url + "/" + ENLACES[documento](encodeURIComponent(numero), encodeURIComponent(vigencia)), "_blank");
        },
        abrirNumero(fila) {
            const tipo = this.objGenerado?.tipo_comprobante || this.objFiltros.tipo_comprobante;
            this.abrir(DOCUMENTO_DE[tipo][fila.clase == "nomina" ? "nomina" : "documento"], fila.numero, fila.vigencia);
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
