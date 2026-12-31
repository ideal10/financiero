/**
 * Presupuesto > Captura de presupuesto inicial > Inicial de inversión: el
 * valor inicial de cada rubro de inversión del plan de desarrollo por
 * situación de fondos, con sus atributos CUIPO. Los datos vienen de
 * app/Http/Controllers/Presupuesto/Procesos/PresupuestoInicial/InversionInicialController.php
 * (ver docs/es/presupuesto/presupuesto-inicial-inversion.md).
 */
import { confirmarDescartar, huella, protegerSalida } from "../../../utils/cambios_sin_guardar.js";

const base = base_url + "/presupuesto/procesos/captura-presupuesto-inicial-inversion/";

const MEDIOS_PAGO = { CSF: "Con situación de fondos", SSF: "Sin situación de fondos" };

const VISTAS = { todos: "Todos", con_valor: "Con presupuesto", sin_valor: "Sin presupuesto" };

const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono === "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

const formato = (valor) => Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

/** Parte un código en tramos unidos por punto: 430100100 con [2, 2, 3, 2] es 43.01.001.00. */
const tramos = (codigo, longitudes) => {
    let posicion = 0;
    return longitudes.map((largo) => {
        const parte = String(codigo || "").substr(posicion, largo);
        posicion += largo;
        return parte;
    }).join(".");
};

const app = {
    data() {
        return {
            mediosPago: MEDIOS_PAGO,
            vistas: VISTAS,
            blnPermisoEditar: false,
            strFinalizado: "",

            arrPdts: [],
            arrVigencias: [],
            arrSecciones: [],
            arrDependencias: [],
            arrVigenciasGasto: [],
            arrPoliticasPublicas: [],
            objFiltro: { pdt: "", vigencia: "", seccion: "", dependencia: "" },

            arrRubros: [],
            blnCargando: false,
            strBuscar: "",
            strSector: "",
            strVista: "todos",

            blnModal: false,
            objRubro: null,
            objEdicion: {},
            blnGuardado: false,
            arrVigenciasGuardadas: [],
            arrDetallesSectorial: [],
            arrSectorialesGasto: [],
            objErrores: {},
            blnGuardando: false,
            huellaInicial: "",
        };
    },
    computed: {
        /** Con permiso de escritura y la vigencia sin finalizar (ver Liquidación del presupuesto inicial). */
        blnPuedeEditar() {
            return this.blnPermisoEditar && !this.strFinalizado;
        },
        floPlaneacion() {
            return this.arrRubros.reduce((suma, r) => suma + Number(r.valor_planeacion || 0), 0);
        },
        floPresupuesto() {
            return this.arrRubros.reduce((suma, r) => suma + Number(r.valor_presupuesto || 0), 0);
        },
        intConPresupuesto() {
            return this.arrRubros.filter((r) => r.valor_presupuesto !== null).length;
        },
        sectores() {
            const sectores = new Map();
            this.arrRubros.forEach((r) => sectores.set(r.sector, { codigo: r.sector, nombre: r.nombre_sector }));
            return [...sectores.values()].sort((a, b) => Number(a.codigo) - Number(b.codigo));
        },
        rubrosVisibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            return this.arrRubros.filter((r) => {
                if (this.strSector && r.sector !== this.strSector) {
                    return false;
                }
                if (this.strVista === "con_valor" && r.valor_presupuesto === null) {
                    return false;
                }
                if (this.strVista === "sin_valor" && r.valor_presupuesto !== null) {
                    return false;
                }
                return !texto || [r.rubro, r.bpin, r.proyecto, r.indicador, r.nombre_indicador, r.fuente, r.nombre_fuente, r.meta]
                    .join(" ").toLowerCase().includes(texto);
            });
        },
        /** Los rubros visibles agrupados por sector y programa, en el orden del plan. */
        grupos() {
            const grupos = new Map();
            this.rubrosVisibles.forEach((r) => {
                const clave = r.sector + "|" + r.programa;
                if (!grupos.has(clave)) {
                    grupos.set(clave, { clave, sector: r.sector, nombre_sector: r.nombre_sector, programa: tramos(r.programa, [2, 2]), nombre_programa: r.nombre_programa, rubros: [] });
                }
                grupos.get(clave).rubros.push(r);
            });
            return [...grupos.values()];
        },
        /** Lo guardado del rubro en la misma situación de fondos y otra vigencia del gasto. */
        otrasVigencias() {
            return this.arrVigenciasGuardadas.filter((v) => v.codigo !== this.objEdicion.vigencia_gasto && Number(v.valor) !== 0);
        },
        hayCambios() {
            return this.blnModal && this.blnPuedeEditar && huella(this.objEdicion) !== this.huellaInicial;
        },
    },
    async mounted() {
        protegerSalida(() => this.hayCambios);
        const respuesta = await this.post("datos");
        if (!respuesta.status) {
            alerta(respuesta.msg, "error");
            return;
        }
        this.blnPermisoEditar = respuesta.puede_editar;
        this.arrPdts = respuesta.pdts;
        this.arrVigencias = respuesta.vigencias;
        this.arrSecciones = respuesta.secciones;
        this.arrDependencias = respuesta.dependencias;
        this.arrVigenciasGasto = respuesta.vigencias_gasto;
        this.arrPoliticasPublicas = respuesta.politicas_publicas;
        this.objFiltro.vigencia = this.arrVigencias.includes(respuesta.vigencia_actual) ? respuesta.vigencia_actual : (this.arrVigencias[this.arrVigencias.length - 1] ?? "");
        if (this.arrPdts.length === 1) {
            this.objFiltro.pdt = this.arrPdts[0].codigo;
        }
        await this.cargarRubros();
    },
    methods: {
        formato,

        codigoIndicador(codigo) {
            return tramos(codigo, [2, 2, 3, 2]);
        },

        codigoProducto(codigo) {
            return tramos(codigo, [2, 2, 3]);
        },

        async post(ruta, datos = {}) {
            const formData = new FormData();
            Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
            try {
                const response = await fetch(base + ruta, { method: "POST", body: formData });
                return await response.json();
            } catch (error) {
                return { status: false, msg: "No se pudo comunicar con el servidor." };
            }
        },

        async cargarRubros() {
            this.arrRubros = [];
            if (!this.objFiltro.pdt || !this.objFiltro.vigencia) {
                return;
            }
            this.blnCargando = true;
            const filtro = { ...this.objFiltro };
            const respuesta = await this.post("rubros", filtro);
            if (huella(filtro) !== huella(this.objFiltro)) {
                return;
            }
            this.blnCargando = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.arrRubros = respuesta.rubros;
            this.strFinalizado = respuesta.finalizado || "";
            if (this.strSector && !this.arrRubros.some((r) => r.sector === this.strSector)) {
                this.strSector = "";
            }
        },

        async abrirRubro(rubro) {
            this.objRubro = rubro;
            this.objErrores = {};
            const medioPago = rubro.valor_presupuesto !== null && Number(rubro.valor_csf) === 0 && Number(rubro.valor_ssf) !== 0 ? "SSF" : "CSF";
            if (await this.cargarSituacion(medioPago)) {
                this.blnModal = true;
                this.$nextTick(() => this.$refs.valor?.focus());
            }
        },

        /**
         * Lo guardado del rubro en una situación de fondos y una vigencia del
         * gasto (sin ella, la primera que tenga). Sin nada guardado se propone
         * el valor de planeación y los atributos por defecto, como la pantalla
         * anterior; en otra vigencia del gasto, lo que falta de la planeación.
         */
        async cargarSituacion(medioPago, vigenciaGasto = "") {
            const rubro = this.objRubro;
            const respuesta = await this.post("presupuesto", {
                vigencia: this.objFiltro.vigencia, bpin: rubro.bpin, indicador: rubro.indicador, meta: rubro.meta,
                fuente: rubro.fuente, medio_pago: medioPago, vigencia_gasto: vigenciaGasto, sector: rubro.sector,
            });
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return false;
            }
            this.arrDetallesSectorial = respuesta.detalles_sectorial;
            this.arrSectorialesGasto = respuesta.sectoriales_gasto;
            const guardado = respuesta.presupuesto;
            this.blnGuardado = guardado !== null;
            this.arrVigenciasGuardadas = respuesta.vigencias_guardadas;
            const propuesto = vigenciaGasto ? Math.max(0, Number(rubro.valor_planeacion || 0) - Number(rubro.valor_presupuesto || 0)) : rubro.valor_planeacion;
            this.objEdicion = {
                medio_pago: medioPago,
                valor: formato(guardado ? guardado.valor : propuesto),
                vigencia_gasto: guardado?.vigencia_gasto || vigenciaGasto || "1",
                politica_publica: guardado?.politica_publica || "1",
                detalle_sectorial: guardado?.detalle_sectorial || "0",
                sectorial_gasto: guardado?.sectorial_gasto || "0",
            };
            this.huellaInicial = huella(this.objEdicion);
            return true;
        },

        async cambiarSituacion(medioPago) {
            if (medioPago === this.objEdicion.medio_pago || !(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            this.objErrores = {};
            await this.cargarSituacion(medioPago);
        },

        /**
         * Cada vigencia del gasto tiene su valor. Si ni la que estaba ni la
         * escogida tienen algo guardado, se conserva lo escrito.
         */
        async cambiarVigenciaGasto(evento) {
            const anterior = this.objEdicion.vigencia_gasto;
            const nueva = evento.target.value;
            const estaGuardada = this.arrVigenciasGuardadas.some((v) => v.codigo === nueva);
            if (!this.blnGuardado && !estaGuardada) {
                this.objEdicion.vigencia_gasto = nueva;
                return;
            }
            if (!(await confirmarDescartar(this.hayCambios)) || !(await this.cargarSituacion(this.objEdicion.medio_pago, nueva))) {
                evento.target.value = anterior;
                return;
            }
            this.objErrores = {};
        },

        async cerrarRubro() {
            if (!(await confirmarDescartar(this.hayCambios))) {
                return;
            }
            this.blnModal = false;
        },

        /** Deja el valor con separador de miles y hasta dos decimales mientras se escribe. */
        escribirValor() {
            const limpio = String(this.objEdicion.valor ?? "").replace(/[^\d.]/g, "");
            const [entero, ...resto] = limpio.split(".");
            const decimales = resto.join("").slice(0, 2);
            const conMiles = (entero || "").replace(/^0+(?=\d)/, "").replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            this.objEdicion.valor = limpio.includes(".") ? (conMiles || "0") + "." + decimales : conMiles;
        },

        async guardar() {
            if (this.blnGuardando || !this.blnPuedeEditar) {
                return;
            }
            const rubro = this.objRubro;
            this.blnGuardando = true;
            const respuesta = await this.post("guardar", {
                pdt: this.objFiltro.pdt,
                vigencia: this.objFiltro.vigencia,
                bpin: rubro.bpin,
                indicador: rubro.indicador,
                meta: rubro.meta,
                fuente: rubro.fuente,
                ...this.objEdicion,
                valor: String(this.objEdicion.valor || "0").replace(/,/g, ""),
            });
            this.blnGuardando = false;
            if (!respuesta.status) {
                this.objErrores = respuesta.errores || {};
                alerta(respuesta.msg, "error");
                return;
            }
            this.blnModal = false;
            Swal.fire({ icon: "success", title: "Guardado", text: respuesta.msg, confirmButtonText: "Continuar", timer: 1500 });
            await this.cargarRubros();
        },

        /** El PDF o el Excel del presupuesto de inversión del plan, la vigencia y la sección elegidos. */
        exportar(formatoArchivo) {
            if (!this.objFiltro.pdt || !this.objFiltro.vigencia) {
                alerta("Seleccione el plan de desarrollo y la vigencia.");
                return;
            }
            const parametros = new URLSearchParams({ ...this.objFiltro });
            window.open(base + formatoArchivo + "?" + parametros.toString(), "_blank");
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
