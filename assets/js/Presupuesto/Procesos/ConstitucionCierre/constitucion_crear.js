/**
 * Presupuesto > Constitución cierre presupuestal > Constituir: los saldos de
 * los RP al cierre, los que se eligen y el acto (ver
 * docs/es/presupuesto/constitucion-cierre.md).
 */
import { alerta, fecha, formato, post, urlRp } from "./constitucion_comun.js";

const POR_PAGINA = 100;

/** Como NuevaConstitucion::LARGO_MINIMO. */
const LARGO_MINIMO = 10;

/** Los topes del artículo 78 del Decreto 111 de 1996, como referencia. */
const TOPES = [
    { clase: "Funcionamiento", campo: "funcionamiento", tope: 2 },
    { clase: "Inversión", campo: "inversion", tope: 15 },
];

const app = {
    data() {
        return {
            strRuta: "",
            blnReservas: false,
            arrVigencias: [],
            strVigencia: "",
            strHoy: "",
            objPlazo: null,
            arrLineas: [],
            arrFenecen: [],
            objConstituidas: { cantidad: 0, valor: 0 },
            strAviso: "",
            objApropiacion: null,
            arrTiposActo: [],
            blnPuedeGuardar: false,
            objActo: { tipo_acto: 3, numero_acto: "", fecha: "", concepto: "", motivo_extemporanea: "", ordenador: "", ordenador_cargo: "", responsable: "", responsable_cargo: "" },
            strVista: "todas",
            strBuscar: "",
            strClase: "",
            strFuente: "",
            strJustificacion: "",
            intPagina: 1,
            blnCargando: false,
            blnGuardando: false,
        };
    },
    computed: {
        arrVistas() {
            return [
                { codigo: "todas", nombre: "Pendientes" },
                { codigo: "elegidas", nombre: "Elegidas" },
                { codigo: "fenecen", nombre: "Fenecen" },
            ];
        },
        arrElegidas() {
            return this.arrLineas.filter((linea) => linea.elegida);
        },
        numElegido() {
            return this.suma(this.arrElegidas);
        },
        arrSinJustificar() {
            return this.arrElegidas.filter((linea) => linea.justificacion.trim().length < LARGO_MINIMO);
        },
        arrVisibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            const lineas = { todas: this.arrLineas, elegidas: this.arrElegidas, fenecen: this.arrFenecen }[this.strVista];
            return lineas.filter(
                (linea) =>
                    (!this.strClase || linea.clase == this.strClase) &&
                    (!this.strFuente || linea.fuente == this.strFuente) &&
                    (!texto || [linea.rp, linea.documento, linea.tercero, linea.contrato, linea.objeto, linea.rubro, linea.descripcion, linea.soporte].join(" ").toLowerCase().includes(texto)),
            );
        },
        intPaginas() {
            return Math.max(1, Math.ceil(this.arrVisibles.length / POR_PAGINA));
        },
        arrPagina() {
            const inicio = (Math.min(this.intPagina, this.intPaginas) - 1) * POR_PAGINA;
            return this.arrVisibles.slice(inicio, inicio + POR_PAGINA);
        },
        blnTodas() {
            return this.arrVisibles.length > 0 && this.arrVisibles.every((linea) => linea.elegida);
        },
        blnExtemporanea() {
            return this.objPlazo !== null && this.objActo.fecha > this.objPlazo.limite;
        },
        strFechaMaxima() {
            return this.strHoy < this.objPlazo.fenece ? this.strHoy : this.objPlazo.fenece;
        },
        /** Lo elegido de cada clase frente a su apropiación definitiva. */
        arrLimites() {
            if (!this.objApropiacion) {
                return [];
            }
            return TOPES.filter(({ campo }) => this.objApropiacion[campo] > 0).map(({ clase, campo, tope }) => {
                const base = this.objApropiacion[campo];
                const porcentaje = (this.suma(this.arrElegidas.filter((linea) => linea.clase == clase)) / base) * 100;
                return { nombre: clase, base, tope, porcentaje: porcentaje.toFixed(2), supera: porcentaje > tope };
            });
        },
    },
    watch: {
        strVista: "primeraPagina",
        strBuscar: "primeraPagina",
        strClase: "primeraPagina",
        strFuente: "primeraPagina",
        intPaginas(total) {
            this.intPagina = Math.min(this.intPagina, total);
        },
    },
    mounted() {
        this.strRuta = this.$refs.ruta.value;
        this.blnReservas = this.$refs.tipo.value == "R";
        this.cargar();
    },
    methods: {
        fecha,
        formato,
        primeraPagina() {
            this.intPagina = 1;
        },
        suma(lineas) {
            return Math.round(lineas.reduce((total, linea) => total + Number(linea.valor), 0) * 100) / 100;
        },
        recortar(texto, largo = 120) {
            return texto.length > largo ? texto.slice(0, largo - 1) + "…" : texto;
        },
        /** Los valores distintos de una columna, para los filtros. */
        opciones(campo) {
            return [...new Set([...this.arrLineas, ...this.arrFenecen].map((linea) => linea[campo]).filter(Boolean))].sort();
        },
        enlaceRp(linea) {
            return urlRp(linea.rp, this.strVigencia);
        },

        async cargar() {
            this.blnCargando = true;
            const respuesta = await post(this.strRuta + "saldos", { vigencia: this.strVigencia });
            this.blnCargando = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.arrVigencias = respuesta.vigencias;
            this.strVigencia = respuesta.vigencia;
            this.strHoy = respuesta.hoy;
            this.objPlazo = respuesta.plazo;
            // Las cuentas por pagar vienen elegidas: son obligaciones ciertas. Las reservas se eligen y justifican una a una.
            this.arrLineas = respuesta.lineas.map((linea) => ({ ...linea, elegida: !this.blnReservas }));
            this.arrFenecen = respuesta.fenecen;
            this.objConstituidas = respuesta.constituidas;
            this.strAviso = respuesta.aviso;
            this.objApropiacion = respuesta.apropiacion;
            this.arrTiposActo = respuesta.tipos_acto;
            this.blnPuedeGuardar = respuesta.puede_guardar;
            this.strClase = "";
            this.strFuente = "";
            this.objActo.fecha = this.strFechaMaxima;
            this.objActo.concepto = (this.blnReservas ? "Constitución de las reservas de apropiación" : "Constitución de las cuentas por pagar") + " a 31 de diciembre de " + this.strVigencia;
            Object.entries(respuesta.firmantes).forEach(([campo, valor]) => (this.objActo[campo] = this.objActo[campo] || valor));
        },

        elegirTodas(elegida) {
            this.arrVisibles.slice().forEach((linea) => (linea.elegida = elegida));
        },
        aplicarJustificacion() {
            this.arrSinJustificar.slice().forEach((linea) => (linea.justificacion = this.strJustificacion.trim()));
        },

        async guardar() {
            if (this.blnGuardando || this.blnCargando || !this.objPlazo) {
                return;
            }
            if (!this.objPlazo.abierto) {
                alerta("La vigencia " + this.strVigencia + " no ha terminado: se constituye desde el " + fecha(this.objPlazo.corte) + ".");
                return;
            }
            if (!this.arrElegidas.length) {
                alerta("Seleccione al menos un registro.");
                return;
            }
            if (this.blnReservas && this.arrSinJustificar.length) {
                this.strVista = "elegidas";
                alerta("Hay " + this.arrSinJustificar.length + " reservas sin justificación (mínimo " + LARGO_MINIMO + " caracteres).");
                return;
            }
            const sobrantes = this.arrLineas.length - this.arrElegidas.length;
            const confirmacion = await Swal.fire({
                icon: "question",
                title: "¿Constituir $" + formato(this.numElegido) + "?",
                text: this.arrElegidas.length + " registros de " + this.strVigencia + "." + (sobrantes ? " Quedan " + sobrantes + " sin elegir, que puede constituir después." : ""),
                showCancelButton: true,
                confirmButtonText: "Sí, constituir",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.blnGuardando = true;
            const respuesta = await post(this.strRuta + "guardar", {
                ...this.objActo,
                vigencia: this.strVigencia,
                total: this.numElegido,
                lineas: JSON.stringify(this.arrElegidas.map(({ llave, justificacion }) => ({ llave, justificacion }))),
            });
            this.blnGuardando = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            await Swal.fire({ icon: "success", title: "Listo", text: respuesta.msg, timer: 1800, showConfirmButton: false });
            window.location.href = base_url + "/" + this.strRuta + "ver/" + respuesta.id;
        },

        excel() {
            if (!this.arrLineas.length) {
                alerta("No hay saldos para exportar.");
                return;
            }
            window.open(base_url + "/" + this.strRuta + "excel?vigencia=" + this.strVigencia, "_blank");
        },
    },
};

Vue.createApp(app).mount("#myapp");
