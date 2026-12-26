/**
 * Planeación > Solicitud de proyecto: Crear y Ver
 * (docs/es/planeacion/solicitud-proyecto.md). Cada proyecto muestra los
 * recursos que tiene en el banco en el año de la solicitud; se piden los que
 * tengan un valor escrito. Los pasos funcionan como los de la obligación
 * (assets/js/Tesoreria/Pagos/obligaciones.js).
 */
import { ElegirFecha } from "../../Components/elegir_fecha.js";
import { ymd } from "../../utils/buscador.js";
import { enMiles, formatNumber, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { cicloComun } from "./ciclo_comun.js";

const urlBase = base_url + "/planeacion/procesos/solicitud-proyecto/";

/** Los pasos del formulario, con lo que se hace en cada uno. */
const PASOS = [
    { nombre: "Proyecto", ayuda: "Elija uno o varios proyectos y diga qué área solicita y para qué. La solicitud vence a los 120 días si no se certifica." },
    { nombre: "Recursos", ayuda: "Escriba el valor solo en los recursos que necesita. Disponible es lo que queda por certificar en el año, con las modificaciones al proyecto hechas en Planeación." },
    { nombre: "Actividades", ayuda: "Agregue las actividades de cada indicador al que le pidió recursos." },
    { nombre: "Revisar y guardar", ayuda: "Revise los datos antes de guardar. Para corregir, haga clic en el paso." },
];
const REVISAR = PASOS.length;
/** El paso en que se corrige cada campo que rechaza el servidor. */
const PASO_DEL_CAMPO = { fecha: 1, solicita: 1, objeto: 1, renglones: 2, acuerdo: 2, futuras: 2, actividades: 3 };

const sinFiltros = () => ({ disponible: "", programa: "", indicador: "", fuente: "" });
/** Sin tildes ni mayúsculas, para que "via" encuentre "VÍA". */
const normalizar = (texto) => String(texto).normalize("NFD").replace(/\p{M}/gu, "").toLowerCase();

/** Como Renglon::rubro(): sin los espacios que el banco deja al final de la meta. */
const llave = (recurso) => [recurso.indicador, recurso.meta, recurso.fuente, recurso.medio_pago].map((codigo) => String(codigo).trim()).join("|");

/**
 * Los recursos del banco agrupados por indicador, con lo pedido de cada uno.
 * Uno pedido que no está en el banco queda marcado, para quitarlo.
 */
function porIndicador(recursos, pedidos, actividades) {
    const valores = new Map(pedidos.map((pedido) => [llave(pedido), pedido]));
    const filas = recursos.map((recurso) => ({ ...recurso, valor: valores.get(llave(recurso))?.valor ?? "", enBanco: true }));
    const conocidas = new Set(filas.map(llave));
    filas.push(...pedidos.filter((pedido) => !conocidas.has(llave(pedido))).map((pedido) => ({ ...pedido, disponible: null, enBanco: false })));

    const indicadores = new Map();
    filas.forEach((fila) => {
        if (!indicadores.has(fila.indicador)) {
            indicadores.set(fila.indicador, {
                codigo: fila.indicador,
                nombre: fila.nombre_indicador,
                unidad: fila.unidad,
                renglones: [],
                actividades: actividades.filter((actividad) => actividad.indicador === fila.indicador).map((actividad) => ({ descripcion: actividad.descripcion })),
                nueva: "",
            });
        }
        indicadores.get(fila.indicador).renglones.push(fila);
    });
    return [...indicadores.values()];
}

Vue.createApp({
    components: { "elegir-fecha": ElegirFecha },
    mixins: [cicloComun(urlBase)],
    data() {
        return {
            intPaso: 1,
            /** Hasta dónde ha llegado: solo esos pasos se marcan como hechos. */
            intPasoMaximo: 1,
            /** Lo que falta se dice al intentar avanzar, no antes. */
            isFaltaVisible: false,
            isFuturasAbierto: false,

            // La ventana de proyectos; los del año están en arrModal.
            objFiltros: sinFiltros(),
            /** Los id marcados para agregar. */
            arrMarcados: [],
            strFecha: ymd(new Date()),
            /** El año con que se leyeron los recursos. */
            strVigencia: "",
            strVencimiento: "",
            strNombreEstado: "",
            intSolicita: "",
            strObjeto: "",
            objCertificado: null,
            arrAreas: [],
            arrProyectos: [],
            strAcuerdo: "",
            strObjetoFuturas: "",
            arrFuturas: [],
        };
    },
    computed: {
        renglones() {
            return this.arrProyectos.flatMap((proyecto) => proyecto.indicadores.flatMap((indicador) => indicador.renglones.filter((renglon) => parseNumber(renglon.valor) > 0).map((renglon) => ({
                proyecto: proyecto.id,
                indicador: renglon.indicador,
                meta: renglon.meta,
                fuente: renglon.fuente,
                medio_pago: renglon.medio_pago,
                valor: parseNumber(renglon.valor),
            }))));
        },
        actividades() {
            return this.arrProyectos.flatMap((proyecto) => proyecto.indicadores.filter((indicador) => this.totalIndicador(indicador) > 0)
                .flatMap((indicador) => indicador.actividades.map((actividad) => ({ proyecto: proyecto.id, indicador: indicador.codigo, descripcion: actividad.descripcion.trim() }))));
        },
        formulario() {
            return {
                fecha: this.strFecha,
                solicita: String(this.intSolicita),
                objeto: this.strObjeto.trim(),
                renglones: this.renglones,
                actividades: this.actividades,
                acuerdo: this.strAcuerdo.trim(),
                objeto_futuras: this.strObjetoFuturas.trim(),
                futuras: this.arrFuturas.map((futura) => ({ ...futura, valor: parseNumber(futura.valor) })),
            };
        },
        total() {
            return round2(this.renglones.reduce((total, renglon) => total + renglon.valor, 0));
        },
        totalFuturas() {
            return round2(this.arrFuturas.reduce((total, futura) => total + parseNumber(futura.valor), 0));
        },
        vencimiento() {
            if (!this.strFecha) {
                return "";
            }
            const [anio, mes, dia] = this.strFecha.split("-").map(Number);
            return ymd(new Date(anio, mes - 1, dia + 120));
        },
        renglonesPedidos() {
            return this.arrProyectos.flatMap((proyecto) => proyecto.indicadores.flatMap((indicador) => indicador.renglones));
        },
        /** Lo pedido de cada rubro de Presupuesto: las metas que lo comparten gastan el mismo disponible. */
        pedidoPorRubro() {
            return this.renglonesPedidos.reduce((suma, renglon) => ({ ...suma, [renglon.rubro]: round2((suma[renglon.rubro] ?? 0) + parseNumber(renglon.valor)) }), {});
        },
        /** Lo pedido que supera lo disponible: aquí solo se avisa. */
        excedidos() {
            return this.renglonesPedidos.filter((renglon) => this.excede(renglon)).length;
        },
        /** Lo pedido que alcanza solo por modificaciones que Presupuesto todavía no tiene. */
        enEspera() {
            return this.renglonesPedidos.filter((renglon) => this.esperaPresupuesto(renglon)).length;
        },
        fueraDelBanco() {
            return this.isEditable && this.arrProyectos.some((proyecto) => proyecto.indicadores.some((indicador) => indicador.renglones.some((renglon) => !renglon.enBanco && parseNumber(renglon.valor) > 0)));
        },
        // ---------- La ventana de proyectos ----------

        /** Los que cumplen la búsqueda y los filtros, sin mirar el disponible. */
        proyectosBuscados() {
            const palabras = normalizar(this.strBuscarModal).split(/\s+/).filter(Boolean);
            const { programa, indicador, fuente } = this.objFiltros;
            return this.arrModal.filter((fila) =>
                (programa === "" || fila.codigo_programa === programa)
                && (indicador === "" || fila.indicadores.some((otro) => otro.code === indicador))
                && (fuente === "" || fila.fuentes.some((otra) => otra.code === fuente))
                && palabras.every((palabra) => fila.busqueda.includes(palabra)));
        },
        proyectosFiltrados() {
            const { disponible } = this.objFiltros;
            return this.proyectosBuscados.filter((fila) => disponible === "" || (fila.disponible > 0) === (disponible === "si"));
        },
        opcionesDisponible() {
            const con = this.proyectosBuscados.filter((fila) => fila.disponible > 0).length;
            return [
                { valor: "", nombre: "Todos", cantidad: this.proyectosBuscados.length },
                { valor: "si", nombre: "Con disponible", cantidad: con },
                { valor: "no", nombre: "Sin disponible", cantidad: this.proyectosBuscados.length - con },
            ];
        },
        /** Solo lo que tienen los proyectos de ese año. */
        opcionesFiltro() {
            const distintos = (lista) => [...new Map(lista.map((item) => [item.code, item])).values()].sort((uno, otro) => uno.code.localeCompare(otro.code, "es", { numeric: true }));
            return {
                programas: distintos(this.arrModal.map((fila) => ({ code: fila.codigo_programa, name: fila.programa.replace(/^\S+ - /, "") }))),
                indicadores: distintos(this.arrModal.flatMap((fila) => fila.indicadores)),
                fuentes: distintos(this.arrModal.flatMap((fila) => fila.fuentes)),
            };
        },
        hayFiltros() {
            return this.strBuscarModal.trim() !== "" || Object.values(this.objFiltros).some((valor) => valor !== "");
        },
        textoSinProyectos() {
            if (this.isLoading) {
                return "Buscando…";
            }
            return this.arrModal.length ? "Ningún proyecto coincide. Pruebe con menos palabras o limpie los filtros." : `No hay proyectos inscritos con recursos en ${this.strFecha.slice(0, 4)}. Revise la fecha de la solicitud.`;
        },
        /** Cuenta también los marcados que la búsqueda no deja ver. */
        textoMarcados() {
            const cantidad = this.arrMarcados.length;
            if (cantidad === 0) {
                return "Ningún proyecto marcado";
            }
            const ocultos = this.arrMarcados.filter((id) => !this.proyectosFiltrados.some((fila) => fila.id === id)).length;
            return `${cantidad} ${cantidad === 1 ? "marcado" : "marcados"}${ocultos ? ` (${ocultos} fuera de esta búsqueda)` : ""}`;
        },

        // ---------- La solicitud ----------

        nombreArea() {
            return this.arrAreas.find((area) => area.code === this.intSolicita)?.name ?? "";
        },
        totalDisponible() {
            return round2(this.arrProyectos.reduce((total, proyecto) => total + this.disponible(proyecto), 0));
        },
        quedaria() {
            return round2(this.totalDisponible - this.total);
        },
        hayFuturas() {
            return this.arrFuturas.length > 0 || this.strAcuerdo.trim() !== "" || this.strObjetoFuturas.trim() !== "";
        },
        isFuturasVisible() {
            return this.isFuturasAbierto || this.hayFuturas;
        },
        /** Lo que hace falta para guardar, con el paso en que se corrige; el servidor lo revisa otra vez. */
        requisitos() {
            const vigencia = this.strFecha.slice(0, 4);
            const lista = [
                { paso: 1, nombre: "fecha", listo: this.strFecha !== "" },
                { paso: 1, nombre: "proyecto", listo: this.arrProyectos.length > 0 },
            ];
            // Sin proyecto no se ven los demás campos.
            if (this.arrProyectos.length > 0) {
                const indicadores = this.arrProyectos.flatMap((proyecto) => this.conValor(proyecto));
                lista.push(
                    { paso: 1, nombre: "área que solicita", listo: this.intSolicita !== "" },
                    { paso: 1, nombre: "objeto", listo: this.strObjeto.trim() !== "" },
                    { paso: 2, nombre: this.arrProyectos.length > 1 ? "valor en cada proyecto" : "valor de al menos un recurso", listo: this.arrProyectos.every((proyecto) => this.totalProyecto(proyecto) > 0) },
                    { paso: 3, nombre: "una actividad en cada indicador", listo: indicadores.every((indicador) => indicador.actividades.length > 0) },
                );
                const pendientes = [
                    [1, `leer los recursos de ${vigencia}: elija la fecha otra vez`, vigencia !== "" && vigencia !== this.strVigencia],
                    [1, `quitar el proyecto que no tiene recursos en ${vigencia}`, this.arrProyectos.some((proyecto) => proyecto.indicadores.length === 0)],
                    [2, "quitar los recursos que no están en el banco", this.fueraDelBanco],
                    [2, "número del acuerdo", this.arrFuturas.length > 0 && this.strAcuerdo.trim() === ""],
                    [2, `año posterior a ${vigencia} y valor de cada vigencia futura`, this.arrFuturas.some((futura) => !/^\d{4}$/.test(futura.vigencia) || futura.vigencia <= vigencia || !(parseNumber(futura.valor) > 0))],
                    [3, "escribir la actividad que está vacía", indicadores.some((indicador) => indicador.actividades.some((actividad) => actividad.descripcion.trim() === ""))],
                ];
                lista.push(...pendientes.filter(([, , falta]) => falta).map(([paso, nombre]) => ({ paso, nombre, listo: false })));
            }
            return lista;
        },
        pasos() {
            const [recursos, actividades] = [this.renglones.length, this.actividades.length];
            const resumenes = [
                this.arrProyectos.length > 1 ? `${this.arrProyectos.length} proyectos` : this.arrProyectos[0] ? `${this.arrProyectos[0].bpin} · ${this.arrProyectos[0].objeto}` : "Proyecto, área y objeto",
                recursos ? `${recursos} · ${this.dinero(this.total)}` : "Cuánto y de qué fuente",
                actividades ? `${actividades} ${actividades === 1 ? "actividad" : "actividades"}` : "Lo que se va a hacer",
                "Resumen de la solicitud",
            ];
            return PASOS.map((paso, indice) => ({
                numero: indice + 1,
                nombre: paso.nombre,
                resumen: resumenes[indice],
                hecho: indice + 1 < this.intPasoMaximo && this.faltantesDe(indice + 1).length === 0,
            }));
        },
        strAyuda() {
            if (this.intConsecutivo > 0 && this.intPaso === REVISAR) {
                return "Puede cambiarla mientras no tenga certificado: haga clic en el paso que quiere corregir.";
            }
            return PASOS[this.intPaso - 1].ayuda;
        },
        strFaltaPaso() {
            const faltantes = this.isFaltaVisible ? this.faltantesDe(this.intPaso) : [];
            return faltantes.length ? "Falta: " + faltantes.map((requisito) => requisito.nombre).join(", ") : "";
        },
        strErrorServidor() {
            return Object.values(this.errores).join(" ");
        },
        /** Lo que hay que saber antes de guardar, pero no lo impide. */
        pendiente() {
            if (this.excedidos === 0) {
                return this.enEspera === 0 ? "" : `${this.enEspera === 1 ? "Un recurso cuenta" : this.enEspera + " recursos cuentan"} con modificaciones de Planeación que Presupuesto todavía no tiene. La solicitud se puede guardar, pero no certificar hasta que se registren allá.`;
            }
            return `${this.excedidos === 1 ? "Un recurso supera" : this.excedidos + " recursos superan"} lo disponible. La solicitud se puede guardar, pero no certificar.`;
        },
        urlCertificado() {
            const certificado = base_url + "/planeacion/procesos/certificado-proyecto/";
            return this.objCertificado ? `${certificado}ver/${this.objCertificado.consecutivo}/${this.objCertificado.vigencia}` : `${certificado}crear?solicitud=${this.intConsecutivo}`;
        },
    },
    watch: {
        /** El aviso del servidor es de lo que se envió: al corregir ya no aplica. */
        formulario() {
            this.errores = {};
        },
        /** Un rechazo del servidor lleva al paso donde se corrige. */
        errores(errores) {
            const paso = PASO_DEL_CAMPO[Object.keys(errores)[0]];
            if (paso) {
                this.mostrarPaso(paso);
            }
        },
    },
    mounted() {
        if (this.$refs.pageType.value === "2") {
            this.abrir(this.$refs.intConsecutivo.value);
        } else {
            this.nueva();
        }
    },
    methods: {
        llave,

        // ---------- Los pasos ----------

        faltantesDe(paso) {
            return this.requisitos.filter((requisito) => !requisito.listo && requisito.paso === paso);
        },

        /** Atrás siempre se puede; adelante, hasta el primer paso incompleto. */
        irPaso(paso) {
            if (paso > this.intPaso) {
                this.agregarEscritas();
            }
            const incompleto = PASOS.findIndex((_, indice) => indice + 1 < paso && this.faltantesDe(indice + 1).length > 0) + 1;
            const destino = paso > this.intPaso && incompleto > 0 ? incompleto : paso;
            this.isFaltaVisible = destino < paso;
            this.mostrarPaso(destino);
        },

        mostrarPaso(paso) {
            if (paso !== this.intPaso) {
                this.intPaso = paso;
                this.intPasoMaximo = Math.max(this.intPasoMaximo, paso);
                this.$nextTick(() => this.$refs.cuerpo?.scrollTo(0, 0));
            }
        },

        async nueva() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.arrAreas = objData.areas;
            this.strVigencia = this.strFecha.slice(0, 4);
            this.marcarGuardado();
        },

        async abrir(id) {
            const objData = await this.post("datos", { consecutivo: id });
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const solicitud = objData.data;
            this.intConsecutivo = Number(id);
            this.arrConsecutivos = objData.consecutivos;
            this.arrAreas = objData.areas;
            this.strFecha = solicitud.fecha_solicitud;
            this.strVigencia = this.strFecha.slice(0, 4);
            this.strVencimiento = solicitud.fecha_vencimiento;
            this.intSolicita = String(solicitud.solicita);
            this.strObjeto = solicitud.objeto;
            this.strEstado = solicitud.estado_visible;
            this.strNombreEstado = solicitud.nombre_estado;
            this.objCertificado = solicitud.certificado;
            this.strAcuerdo = solicitud.numero_vigencia_futura;
            this.strObjetoFuturas = solicitud.objeto_vigencia_futura;
            this.arrFuturas = solicitud.vigencias_futuras.map((futura) => ({ ...futura, valor: formatNumber(futura.valor) }));
            this.arrProyectos = solicitud.detalle.map((proyecto) => ({
                id: proyecto.id,
                bpin: proyecto.bpin,
                objeto: proyecto.objeto,
                programa: `${proyecto.programa.codigo} - ${proyecto.programa.nombre}`,
                indicadores: porIndicador(
                    this.isEditable ? objData.recursos[proyecto.id] ?? [] : [],
                    solicitud.renglones.filter((renglon) => renglon.proyecto === proyecto.id).map((renglon) => ({ ...renglon, valor: formatNumber(renglon.valor) })),
                    solicitud.actividades.filter((actividad) => actividad.proyecto === proyecto.id),
                ),
            }));
            if (this.isEditable) {
                this.intPaso = REVISAR;
                this.intPasoMaximo = REVISAR;
            }
            this.isFaltaVisible = false;
            this.marcarGuardado();
        },

        releer() {
            return this.abrir(this.intConsecutivo);
        },

        abrirProyectos() {
            if (this.strFecha === "") {
                Swal.fire("Falta la fecha", "Los recursos dependen del año de la solicitud.", "warning");
                return;
            }
            this.objFiltros = sinFiltros();
            this.arrMarcados = [];
            this.abrirModal("proyectos");
            this.leerProyectos();
        },

        async leerProyectos() {
            const objData = await this.post("proyectos", { fecha: this.strFecha });
            if (!objData.status) {
                this.strModal = "";
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            const deLista = (lista) => lista.flatMap((item) => [item.code, item.name]);
            this.arrModal = objData.data.map((fila) => ({
                ...fila,
                busqueda: normalizar([fila.bpin, fila.objeto, fila.programa, ...deLista(fila.indicadores), ...deLista(fila.metas), ...deLista(fila.fuentes)].join(" ")),
            }));
        },

        limpiarFiltros() {
            this.objFiltros = sinFiltros();
            this.strBuscarModal = "";
            this.$refs.buscarModal?.focus();
        },

        estaEnSolicitud(fila) {
            return this.arrProyectos.some((proyecto) => proyecto.id === fila.id);
        },

        marcarProyecto(fila) {
            if (!this.estaEnSolicitud(fila)) {
                this.arrMarcados = this.arrMarcados.includes(fila.id) ? this.arrMarcados.filter((id) => id !== fila.id) : [...this.arrMarcados, fila.id];
            }
        },

        async leerRecursos(id) {
            const objData = await this.post("recursos", { proyecto: id, fecha: this.strFecha });
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return null;
            }
            return objData.data;
        },

        /** Agrega los marcados, o ninguno si no se pudo leer los recursos de alguno. */
        async agregarProyectos() {
            if (this.isLoading) {
                return;
            }
            const nuevos = [];
            for (const id of this.arrMarcados) {
                const recursos = await this.leerRecursos(id);
                if (recursos === null) {
                    return;
                }
                const { bpin, objeto, programa } = this.arrModal.find((fila) => fila.id === id);
                nuevos.push({ id, bpin, objeto, programa, indicadores: porIndicador(recursos, [], []) });
            }
            this.arrProyectos.push(...nuevos);
            this.arrMarcados = [];
            this.strModal = "";
        },

        async quitarProyecto(proyecto) {
            if (this.totalProyecto(proyecto) === 0 || (await this.confirmarQuitar("¿Quitar el proyecto?", "También se quitan sus valores y actividades."))) {
                this.arrProyectos = this.arrProyectos.filter((otro) => otro !== proyecto);
            }
        },

        /** Otro año tiene otros recursos: se leen de nuevo y se conservan los valores escritos. */
        async cambiarFecha() {
            const vigencia = this.strFecha.slice(0, 4);
            if (vigencia === "" || vigencia === this.strVigencia) {
                return;
            }
            for (const proyecto of this.arrProyectos) {
                const recursos = await this.leerRecursos(proyecto.id);
                if (recursos === null) {
                    return;
                }
                const pedidos = proyecto.indicadores.flatMap((indicador) => indicador.renglones).filter((renglon) => parseNumber(renglon.valor) > 0);
                const actividades = proyecto.indicadores.flatMap((indicador) => indicador.actividades.map((actividad) => ({ indicador: indicador.codigo, descripcion: actividad.descripcion })));
                proyecto.indicadores = porIndicador(recursos, pedidos, actividades);
            }
            this.strVigencia = vigencia;
        },

        escribirValor(renglon, evento) {
            renglon.valor = enMiles(evento);
        },

        excede(renglon) {
            const valor = parseNumber(renglon.valor);
            return this.isEditable && renglon.disponible !== null && valor > 0 && this.pedidoPorRubro[renglon.rubro] > round2(renglon.disponible);
        },

        esperaPresupuesto(renglon) {
            const valor = parseNumber(renglon.valor);
            return this.isEditable && renglon.disponible !== null && !this.excede(renglon) && valor > 0 && this.pedidoPorRubro[renglon.rubro] > round2(renglon.por_certificar);
        },

        valorDe(renglon) {
            return parseNumber(renglon.valor);
        },

        /** Los recursos del indicador a los que se les escribió valor. */
        pedidos(indicador) {
            return indicador.renglones.filter((renglon) => parseNumber(renglon.valor) > 0);
        },

        conValor(proyecto) {
            return proyecto.indicadores.filter((indicador) => this.pedidos(indicador).length > 0);
        },

        cantidadRecursos(proyecto) {
            return proyecto.indicadores.reduce((total, indicador) => total + indicador.renglones.length, 0);
        },

        /** Lo que se puede pedir, sin restar los recursos que ya se pasaron. */
        disponible(proyecto) {
            const rubros = new Map(proyecto.indicadores.flatMap((indicador) => indicador.renglones).filter((renglon) => renglon.disponible !== null).map((renglon) => [renglon.rubro, Math.max(0, Number(renglon.disponible))]));
            return round2([...rubros.values()].reduce((total, valor) => total + valor, 0));
        },

        /** Sin nada disponible, pedirlo solo borraría lo escrito. */
        tieneDisponible(proyecto) {
            return proyecto.indicadores.some((indicador) => indicador.renglones.some((renglon) => renglon.enBanco && renglon.disponible > 0));
        },

        pedirDisponible(proyecto) {
            proyecto.indicadores.flatMap((indicador) => indicador.renglones).forEach((renglon) => {
                renglon.valor = renglon.enBanco && renglon.disponible > 0 ? formatNumber(renglon.disponible) : "";
            });
        },

        async vaciarValores(proyecto) {
            if (this.totalProyecto(proyecto) > 0 && (await this.confirmarQuitar("¿Dejar los recursos en cero?", "Se borran los valores escritos."))) {
                proyecto.indicadores.flatMap((indicador) => indicador.renglones).forEach((renglon) => {
                    renglon.valor = "";
                });
            }
        },

        totalIndicador(indicador) {
            return round2(indicador.renglones.reduce((total, renglon) => total + parseNumber(renglon.valor), 0));
        },

        totalProyecto(proyecto) {
            return round2(proyecto.indicadores.reduce((total, indicador) => total + this.totalIndicador(indicador), 0));
        },

        agregarActividad(indicador) {
            const descripcion = indicador.nueva.trim();
            if (descripcion !== "") {
                indicador.actividades.push({ descripcion });
                indicador.nueva = "";
            }
        },

        /** Lo que se escribió y no se agregó no se pierde al avanzar. */
        agregarEscritas() {
            this.arrProyectos.flatMap((proyecto) => this.conValor(proyecto)).forEach((indicador) => this.agregarActividad(indicador));
        },

        async quitarActividad(indicador, actividad) {
            if (await this.confirmarQuitar("¿Quitar la actividad?", actividad.descripcion)) {
                indicador.actividades = indicador.actividades.filter((otra) => otra !== actividad);
            }
        },

        agregarFutura() {
            const ultima = this.arrFuturas.at(-1)?.vigencia || this.strFecha.slice(0, 4);
            this.arrFuturas.push({ vigencia: String(Number(ultima) + 1), sector: "", fuente: "", proyecto: this.arrProyectos[0]?.bpin ?? "", valor: "" });
        },

        /** Desde cualquier paso, primero lleva a lo que falta o a revisar. */
        save() {
            if (this.intPaso !== REVISAR) {
                this.irPaso(REVISAR);
                return;
            }
            if (!this.hayCambios) {
                Swal.fire("No hay cambios para guardar", "", "warning");
                return;
            }
            this.guardarDocumento(this.intConsecutivo > 0 ? "¿Guardar los cambios?" : "¿Guardar la solicitud?", { consecutivo: this.intConsecutivo, ...this.formulario });
        },

        anular() {
            this.anularDocumento("¿Anular la solicitud?", "No se podrá certificar ni volver a activar.", { consecutivo: this.intConsecutivo }, this.intConsecutivo);
        },

        pdf() {
            window.open(urlBase + "pdf/" + this.intConsecutivo, "_blank");
        },
    },
}).mount("#myapp");
