/**
 * Parametrización > Banco de proyectos: Crear y Ver
 * (docs/es/planeacion/banco-proyectos.md). El programa trae los indicadores y
 * metas de su plan indicativo; a cada meta se le ponen fuentes por año. El
 * valor vigente de una fuente sale de sus partes y lo calcula el servidor.
 * Los pasos: assets/js/utils/pasos_formulario.js.
 */
import { ElegirFecha } from "../../Components/elegir_fecha.js";
import { ymd } from "../../utils/buscador.js";
import { pasosFormulario } from "../../utils/pasos_formulario.js";
import { enMiles, formatNumber, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { cicloComun } from "./ciclo_comun.js";

const urlBase = base_url + "/planeacion/procesos/banco-proyectos/";

const PASOS = [
    { nombre: "Proyecto", ayuda: "Identifique el proyecto y diga a qué programa del plan de desarrollo y a qué dependencia pertenece." },
    { nombre: "Recursos", ayuda: "Escoja una meta, agregue las fuentes que la financian y escriba su valor. Hace falta al menos una fuente en todo el proyecto." },
    { nombre: "Actividades", ayuda: "Escriba lo que se va a hacer en cada indicador con recursos. La solicitud de proyecto las trae de aquí." },
    { nombre: "Revisar y guardar", ayuda: "Revise los datos antes de guardar. Para corregir, haga clic en el paso." },
];
/** El paso en que se corrige cada campo que rechaza el servidor. */
const PASO_DEL_CAMPO = { bpin: 1, objeto: 1, fecha: 1, responsable: 1, viabilidad: 1, plan: 1, programa: 1, seccion: 1, dependencia: 1, recursos: 2, actividades: 3 };

/** De qué se compone el valor vigente de una fuente (RecursosBanco::COLUMNAS). */
const PARTES = [
    { campo: "inicial", nombre: "Inicial", signo: 1 },
    { campo: "adicion", nombre: "Adición", signo: 1 },
    { campo: "reduccion", nombre: "Reducción", signo: -1 },
    { campo: "credito", nombre: "Crédito", signo: 1 },
    { campo: "contracredito", nombre: "Contracrédito", signo: -1 },
];

/** Sin tildes ni mayúsculas, para que "via" encuentre "VÍA". */
const normalizar = (texto) => String(texto).normalize("NFD").replace(/\p{M}/gu, "").toLowerCase();
const contiene = (texto, buscado) => normalizar(buscado).split(/\s+/).every((palabra) => normalizar(texto).includes(palabra));

/** Como RecursosBanco::llave(). */
const llave = (recurso) => [recurso.vigencia, recurso.indicador, recurso.meta, recurso.fuente, recurso.medio_pago].map((codigo) => String(codigo).trim()).join("|");

let ultimoId = 0;
/** Una fila de la pantalla: sus partes van como se escriben. */
const enFila = (recurso) => ({
    solicitud: 0,
    certificado: 0,
    ...recurso,
    id: ++ultimoId,
    ...Object.fromEntries(PARTES.map(({ campo }) => [campo, Number(recurso[campo]) > 0 ? formatNumber(recurso[campo]) : ""])),
});

/**
 * Los indicadores del plan indicativo con lo guardado en cada uno. Lo guardado
 * de un indicador o una meta que ya no está en el plan se agrega al final: no
 * se pierde al guardar.
 */
function armarIndicadores(delPlan, recursos = [], actividades = []) {
    const indicadores = delPlan.map((indicador) => ({
        ...indicador,
        metas: indicador.metas.map((meta) => ({ ...meta, enPlan: true, recursos: [] })),
        actividades: [],
        nueva: "",
    }));
    const indicadorDe = (codigo) => {
        let indicador = indicadores.find((otro) => otro.codigo === codigo);
        if (!indicador) {
            indicador = { codigo, nombre: "Ya no está en el plan indicativo activo", unidad: "", metas: [], actividades: [], nueva: "" };
            indicadores.push(indicador);
        }
        return indicador;
    };
    recursos.forEach((recurso) => {
        const { metas } = indicadorDe(recurso.indicador);
        let meta = metas.find((otra) => otra.codigo === recurso.meta);
        if (!meta) {
            meta = { codigo: recurso.meta, nombre: "", programado: {}, enPlan: false, recursos: [] };
            metas.push(meta);
        }
        meta.recursos.push(enFila(recurso));
    });
    actividades.forEach(({ indicador, descripcion }) => indicadorDe(indicador).actividades.push({ descripcion }));
    // La misma meta puede estar en dos indicadores.
    indicadores.forEach((indicador) => indicador.metas.forEach((meta) => {
        meta.indicador = indicador.codigo;
        meta.llave = `${indicador.codigo}|${meta.codigo}`;
    }));
    return indicadores;
}

Vue.createApp({
    components: { "elegir-fecha": ElegirFecha },
    mixins: [cicloComun(urlBase), pasosFormulario(PASOS)],
    data() {
        return {
            strBpin: "",
            strObjeto: "",
            strFecha: ymd(new Date()),
            strActualizacion: "",
            strResponsable: "",
            strViabilidad: "",
            strNombreEstado: "",
            intPlan: 0,
            objPrograma: null,
            strSeccion: "",
            strDependencia: "",
            arrIndicadores: [],
            /** La meta escogida en Recursos (meta.llave). */
            strMeta: "",
            objInscripcion: null,
            arrModificaciones: [],
            /** Lo que había al abrir: el servidor rechaza guardar encima de otro cambio. */
            strHuella: "",

            arrPlanes: [],
            arrProgramas: [],
            arrSecciones: [],
            /** null mientras llegan. */
            arrDependencias: null,
            arrAreas: [],
            arrFuentes: [],
            arrViabilidades: [],

            // La ventana de fuentes: si se cambia una, su fila.
            objRecurso: null,
            strVigencia: "",
            strMedioPago: "CSF",
            arrMarcadas: [],
        };
    },
    computed: {
        recursos() {
            return this.arrIndicadores.flatMap((indicador) => this.recursosDe(indicador));
        },
        formulario() {
            return {
                bpin: this.strBpin,
                objeto: this.strObjeto.trim(),
                fecha: this.strFecha,
                responsable: this.strResponsable,
                viabilidad: this.strViabilidad,
                plan: this.intPlan,
                programa: this.objPrograma?.codigo ?? "",
                seccion: this.strSeccion,
                dependencia: this.strDependencia,
                recursos: this.recursos.map((recurso) => ({
                    ...Object.fromEntries(["indicador", "meta", "fuente", "medio_pago", "vigencia"].map((campo) => [campo, recurso[campo]])),
                    ...Object.fromEntries(PARTES.map(({ campo }) => [campo, this.valorParte(recurso, campo)])),
                })),
                actividades: this.arrIndicadores.flatMap((indicador) => indicador.actividades.map((actividad) => ({ indicador: indicador.codigo, descripcion: actividad.descripcion.trim() }))),
            };
        },
        total() {
            return this.totalDe(this.recursos);
        },
        totalesPorAnio() {
            const anios = [...new Set(this.recursos.map((recurso) => recurso.vigencia))].sort();
            return anios.length < 2 ? [] : anios.map((vigencia) => ({ vigencia, valor: this.totalDe(this.recursos.filter((recurso) => recurso.vigencia === vigencia)) }));
        },
        objPlan() {
            return this.arrPlanes.find((plan) => plan.id === this.intPlan);
        },
        anios() {
            return this.objPlan ? Array.from({ length: this.objPlan.hasta - this.objPlan.desde + 1 }, (_, i) => String(this.objPlan.desde + i)) : [];
        },
        indicadoresUsados() {
            return this.arrIndicadores.filter((indicador) => this.recursosDe(indicador).length > 0 || indicador.actividades.length > 0);
        },
        partesConValor() {
            return PARTES.filter(({ campo }) => campo === "inicial" || this.totalParte(campo) > 0);
        },
        tieneModificaciones() {
            return this.partesConValor.length > 1;
        },
        partesModificacion: () => PARTES.filter(({ campo }) => campo !== "inicial"),
        metas() {
            return this.arrIndicadores.flatMap((indicador) => indicador.metas);
        },
        metasConRecursos() {
            return this.metas.filter((meta) => meta.recursos.length > 0).length;
        },
        objMeta() {
            return this.metas.find((meta) => meta.llave === this.strMeta) ?? null;
        },
        objIndicador() {
            return this.arrIndicadores.find((indicador) => indicador.codigo === this.objMeta?.indicador);
        },
        indicadoresSinMetas() {
            return this.arrIndicadores.filter((indicador) => !indicador.metas.length).map((indicador) => this.codigoNombre(indicador.codigo, indicador.nombre)).join("; ");
        },
        /** Cuántas filas hay de cada fuente, para señalar las repetidas. */
        repeticiones() {
            return this.recursos.reduce((suma, recurso) => ({ ...suma, [llave(recurso)]: (suma[llave(recurso)] ?? 0) + 1 }), {});
        },
        /** Por qué no se puede cambiar el BPIN ni la dependencia, o "". */
        bloqueoBpin() {
            const solicitud = this.recursos.find((recurso) => recurso.solicitud > 0)?.solicitud;
            const motivo = solicitud ? `el proyecto está en la solicitud ${solicitud}` : this.arrModificaciones.length ? `el ${this.arrModificaciones[0].nombre} modifica el proyecto` : "";
            return motivo && `No se pueden cambiar el BPIN ni la dependencia: ${motivo}.`;
        },
        /** El año del que salen las dependencias: el de la última actualización o el del registro. */
        strVigenciaDependencias() {
            return (Number.parseInt(this.strActualizacion, 10) > 0 ? this.strActualizacion : this.strFecha).slice(0, 4);
        },
        avisoDependencia() {
            return this.strSeccion && this.arrDependencias?.length === 0 ? `La sección ${this.strSeccion} no tiene dependencias en ${this.strVigenciaDependencias}. Créelas en Parametrización › Presupuesto › Dependencias.` : "";
        },
        requisitos() {
            const vacias = this.arrIndicadores.some((indicador) => indicador.actividades.some((actividad) => actividad.descripcion.trim() === ""));
            return [
                { paso: 1, nombre: "nombre del proyecto", listo: this.strObjeto.trim() !== "" },
                { paso: 1, nombre: "BPIN de 13 caracteres o más", listo: this.strBpin.length >= 13 },
                { paso: 1, nombre: "responsable", listo: this.strResponsable !== "" },
                { paso: 1, nombre: "fecha de registro", listo: this.strFecha !== "" },
                { paso: 1, nombre: "estado del proyecto", listo: this.strViabilidad !== "" },
                { paso: 1, nombre: "programa", listo: this.objPrograma !== null },
                { paso: 1, nombre: "sección y dependencia", listo: this.strSeccion !== "" && this.strDependencia !== "" },
                { paso: 2, nombre: "al menos una fuente", listo: this.recursos.length > 0 },
                { paso: 2, nombre: "quitar las fuentes repetidas", listo: !this.recursos.some((recurso) => this.repetido(recurso)) },
                { paso: 2, nombre: "corregir los valores vigentes negativos", listo: !this.recursos.some((recurso) => this.vigente(recurso) < 0) },
                { paso: 3, nombre: "escribir la actividad que está vacía", listo: !vacias },
            ].filter((requisito) => !requisito.listo || !/^(quitar|corregir|escribir)/.test(requisito.nombre));
        },
        resumenes() {
            const [fuentes, actividades] = [this.recursos.length, this.formulario.actividades.length];
            return [
                [this.strBpin, this.strObjeto].filter(Boolean).join(" · ") || "Datos, programa y dependencia",
                fuentes ? `${fuentes} ${fuentes === 1 ? "fuente" : "fuentes"} · ${this.dinero(this.total)}` : "Cuánto y de qué fuente",
                actividades ? `${actividades} ${actividades === 1 ? "actividad" : "actividades"}` : "Lo que se va a hacer",
                "Resumen del proyecto",
            ];
        },
        strAyuda() {
            return this.intConsecutivo > 0 && this.isUltimoPaso ? "Para corregir el proyecto, haga clic en el paso que quiere cambiar." : this.strAyudaPaso;
        },
        strErrorServidor() {
            return Object.values(this.errores).join(" ");
        },
        isInscripcionDistinta() {
            return this.objInscripcion !== null && Math.abs(this.objInscripcion.valor - this.total) >= 0.01;
        },
        /** Lo que hay que saber, pero no impide guardar. */
        avisos() {
            const enCero = this.recursos.filter((recurso) => this.vigente(recurso) === 0).length;
            const excedidas = this.recursos.filter((recurso) => this.excedeCertificado(recurso)).length;
            const sinActividades = this.indicadoresUsados.filter((indicador) => indicador.actividades.length === 0).length;
            return [
                enCero && (enCero === 1 ? "Una fuente vale cero." : `${enCero} fuentes valen cero.`),
                excedidas && `${excedidas === 1 ? "Una fuente tiene certificado más de lo que vale" : excedidas + " fuentes tienen certificado más de lo que valen"} en el banco. Revise si le falta una adición o un traslado.`,
                this.isEditable && sinActividades && `${sinActividades === 1 ? "Un indicador no tiene" : sinActividades + " indicadores no tienen"} actividades: habrá que escribirlas al solicitar recursos.`,
            ].filter(Boolean);
        },
        pendiente() {
            return this.avisos.join(" ");
        },
        urlInscripcion() {
            return `${base_url}/planeacion/procesos/inscripcion-proyecto/ver/${this.objInscripcion?.id}`;
        },
        urlRadiografia() {
            return `${base_url}/planeacion/reportes/radiografia-proyecto/ver/${encodeURIComponent(this.strBpin)}`;
        },

        programasFiltrados() {
            return this.arrProgramas.filter((programa) => programa.plan === this.intPlan && contiene([programa.codigo, programa.nombre, programa.sector, programa.nombre_sector].join(" "), this.strBuscarModal));
        },
        fuentesFiltradas() {
            return this.arrFuentes.filter((fuente) => contiene(fuente.codigo + " " + fuente.nombre, this.strBuscarModal));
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
        /** Lo marcado puede ya estar en la meta con el otro año o medio de pago. */
        strVigencia() {
            this.arrMarcadas = [];
        },
        strMedioPago() {
            this.arrMarcadas = [];
        },
    },
    mounted() {
        if (this.$refs.pageType.value === "2") {
            this.abrir(this.$refs.intConsecutivo.value);
        } else {
            this.nuevo();
        }
    },
    methods: {
        /** Lo que se escribió y no se agregó no se pierde al avanzar. */
        alAvanzar() {
            this.arrIndicadores.forEach((indicador) => this.agregarActividad(indicador));
        },

        ponerCatalogos(catalogos) {
            this.arrPlanes = catalogos.planes;
            this.arrProgramas = catalogos.programas;
            this.arrSecciones = catalogos.secciones;
            this.arrAreas = catalogos.areas;
            this.arrFuentes = catalogos.fuentes;
            this.arrViabilidades = catalogos.viabilidades;
        },

        async nuevo() {
            const objData = await this.post("datos-iniciales");
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            this.ponerCatalogos(objData.catalogos);
            if (this.arrPlanes.length === 1) {
                this.intPlan = this.arrPlanes[0].id;
            }
            this.marcarGuardado();
        },

        async abrir(id) {
            const objData = await this.post("datos", { consecutivo: id });
            if (!objData.status) {
                this.strError = objData.msg;
                return;
            }
            const proyecto = objData.data;
            /** El código guardado se ve aunque ya no esté en su catálogo. */
            const conActual = (lista, actual) => (actual.code === "" || lista.some((opcion) => opcion.code === actual.code) ? lista : [...lista, { ...actual, name: `${actual.name} (inactiva)`.trim() }]);
            this.ponerCatalogos(objData.catalogos);
            this.arrSecciones = conActual(this.arrSecciones, proyecto.seccion);
            this.arrDependencias = conActual(objData.dependencias, proyecto.dependencia);
            this.arrAreas = conActual(this.arrAreas, proyecto.responsable);
            this.arrConsecutivos = objData.consecutivos;
            this.arrModificaciones = objData.modificaciones;
            this.strHuella = objData.huella;
            this.intConsecutivo = proyecto.id;
            this.strBpin = proyecto.bpin;
            this.strObjeto = proyecto.objeto;
            this.strFecha = proyecto.fecha;
            this.strActualizacion = proyecto.actualizacion;
            this.strResponsable = proyecto.responsable.code;
            this.strViabilidad = proyecto.viabilidad;
            this.strEstado = proyecto.estado;
            this.strNombreEstado = proyecto.nombre_estado;
            this.objInscripcion = proyecto.inscripcion;
            this.intPlan = proyecto.plan;
            this.objPrograma = proyecto.programa;
            this.strSeccion = proyecto.seccion.code;
            this.strDependencia = proyecto.dependencia.code;
            this.arrIndicadores = armarIndicadores(objData.indicadores, proyecto.recursos, proyecto.actividades);
            this.elegirMeta();
            if (this.isEditable) {
                this.abrirEnRevisar();
            }
            this.marcarGuardado();
        },

        releer() {
            return this.abrir(this.intConsecutivo);
        },

        /** Sigue en la que estaba al releer; si no, la primera con recursos o la primera. */
        elegirMeta() {
            if (!this.objMeta) {
                this.strMeta = (this.metas.find((meta) => meta.recursos.length > 0) ?? this.metas[0])?.llave ?? "";
            }
        },

        // ---------- Programa y dependencia ----------

        /** Cambiar el plan o el programa quita las fuentes: se confirma si hay. */
        async confirmarOtrasMetas() {
            const bloqueado = this.recursos.map((recurso) => this.bloqueo(recurso)).find(Boolean);
            if (bloqueado) {
                Swal.fire("No se puede cambiar", bloqueado, "warning");
                return false;
            }
            return this.formulario.recursos.length + this.formulario.actividades.length === 0
                || this.confirmarQuitar("¿Cambiar el programa?", "Se quitan las fuentes y las actividades que ya tiene el proyecto.");
        },

        async cambiarPlan(evento) {
            const plan = Number(evento.target.value);
            if (await this.confirmarOtrasMetas()) {
                this.intPlan = plan;
                this.objPrograma = null;
                this.arrIndicadores = [];
            } else {
                evento.target.value = String(this.intPlan);
            }
        },

        abrirProgramas() {
            if (this.intPlan) {
                this.abrirModal("programas");
            }
        },

        async elegirPrograma(programa) {
            if (programa.codigo === this.objPrograma?.codigo) {
                this.strModal = "";
                return;
            }
            if (this.isLoading || !(await this.confirmarOtrasMetas())) {
                return;
            }
            const objData = await this.post("indicadores", { plan: this.intPlan, programa: programa.codigo });
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return;
            }
            this.objPrograma = programa;
            this.arrIndicadores = armarIndicadores(objData.data);
            this.elegirMeta();
            this.strModal = "";
        },

        cambiarSeccion() {
            this.strDependencia = "";
            this.leerDependencias();
        },

        /** En un proyecto nuevo dependen del año de registro. */
        async leerDependencias() {
            if (this.strSeccion === "" || this.strVigenciaDependencias === "") {
                this.arrDependencias = null;
                return;
            }
            const objData = await this.post("dependencias", { seccion: this.strSeccion, vigencia: this.strVigenciaDependencias });
            this.arrDependencias = objData.status ? objData.data : [];
            if (!this.arrDependencias.some((dependencia) => dependencia.code === this.strDependencia)) {
                this.strDependencia = this.arrDependencias.length === 1 ? this.arrDependencias[0].code : "";
            }
        },

        // ---------- Recursos ----------

        abrirFuentes(recurso = null) {
            const actual = String(new Date().getFullYear());
            this.objRecurso = recurso;
            this.arrMarcadas = [];
            this.strVigencia = recurso?.vigencia || this.strVigencia || (this.anios.includes(actual) ? actual : this.anios.at(-1) ?? "");
            this.strMedioPago = recurso?.medio_pago ?? this.strMedioPago;
            this.abrirModal("fuentes");
        },

        yaTiene(fuente) {
            return this.objMeta.recursos.some((recurso) => recurso !== this.objRecurso && recurso.fuente === fuente.codigo && recurso.vigencia === this.strVigencia && recurso.medio_pago === this.strMedioPago);
        },

        marcarFuente(fuente) {
            if (this.yaTiene(fuente)) {
                return;
            }
            if (this.objRecurso) {
                this.objRecurso.fuente = fuente.codigo;
                this.objRecurso.nombre_fuente = fuente.nombre;
                this.objRecurso.certificado = 0;
                this.strModal = "";
                return;
            }
            this.arrMarcadas = this.arrMarcadas.includes(fuente.codigo) ? this.arrMarcadas.filter((codigo) => codigo !== fuente.codigo) : [...this.arrMarcadas, fuente.codigo];
        },

        /** Queda en el valor de la primera, que es lo que sigue. */
        agregarFuentes() {
            const nuevas = this.arrFuentes.filter((fuente) => this.arrMarcadas.includes(fuente.codigo)).map((fuente) => enFila({
                indicador: this.objMeta.indicador,
                meta: this.objMeta.codigo,
                fuente: fuente.codigo,
                nombre_fuente: fuente.nombre,
                medio_pago: this.strMedioPago,
                vigencia: this.strVigencia,
            }));
            this.objMeta.recursos.push(...nuevas);
            this.strModal = "";
            this.$nextTick(() => document.getElementById("inicial" + nuevas[0]?.id)?.focus());
        },

        async quitarRecurso(meta, recurso) {
            if (this.vigente(recurso) === 0 || (await this.confirmarQuitar("¿Quitar la fuente?", `${recurso.fuente} de la meta ${meta.codigo}, por ${this.dinero(this.vigente(recurso))}.`))) {
                meta.recursos = meta.recursos.filter((otro) => otro !== recurso);
            }
        },

        escribirParte(recurso, campo, evento) {
            recurso[campo] = enMiles(evento);
        },

        valorParte(recurso, campo) {
            return parseNumber(recurso[campo]) || 0;
        },

        vigente(recurso) {
            return round2(PARTES.reduce((total, { campo, signo }) => total + signo * this.valorParte(recurso, campo), 0));
        },

        /** Lo que suman y restan las modificaciones. */
        modificado(recurso) {
            return round2(this.vigente(recurso) - this.valorParte(recurso, "inicial"));
        },

        tienePartes(recurso) {
            return this.partesModificacion.some(({ campo }) => this.valorParte(recurso, campo) > 0);
        },

        tieneError(recurso) {
            return this.repetido(recurso) || this.vigente(recurso) < 0;
        },

        recursosDe(indicador) {
            return indicador.metas.flatMap((meta) => meta.recursos);
        },

        totalDe(recursos) {
            return round2(recursos.reduce((total, recurso) => total + this.vigente(recurso), 0));
        },

        totalParte(campo) {
            return round2(this.recursos.reduce((total, recurso) => total + this.valorParte(recurso, campo), 0));
        },

        nombreParte(campo) {
            return PARTES.find((parte) => parte.campo === campo).nombre.toLowerCase();
        },

        /** Los años del plan y, si no es uno de ellos, el que ya tenía. */
        aniosDe(recurso) {
            return this.anios.includes(recurso.vigencia) ? this.anios : [recurso.vigencia, ...this.anios];
        },

        repetido(recurso) {
            return this.repeticiones[llave(recurso)] > 1;
        },

        excedeCertificado(recurso) {
            return recurso.certificado > 0 && recurso.certificado > this.vigente(recurso) + 0.005;
        },

        /** Los actos que mueven la fuente (RecursosBanco::modificaciones()). */
        modificacionesDe(recurso) {
            return this.arrModificaciones.filter((cambio) => llave(cambio) === llave(recurso));
        },

        /** Por qué no se puede quitar ni cambiar la fuente, o "". */
        bloqueo(recurso) {
            const [cambio] = this.modificacionesDe(recurso);
            if (recurso.solicitud > 0) {
                return `Está en la solicitud ${recurso.solicitud}: solo puede cambiar los valores.`;
            }
            return cambio ? `La modifica el ${cambio.nombre}: solo puede cambiar los valores.` : "";
        },

        textoProgramado(meta, indicador) {
            const textos = Object.entries(meta.programado).filter(([, cantidad]) => cantidad > 0).map(([anio, cantidad]) => `${anio}: ${cantidad.toLocaleString("en-US")}`);
            return textos.length ? `Programado (${indicador.unidad}) ${textos.join(" · ")}` : "Sin cantidad programada";
        },

        // ---------- Actividades ----------

        agregarActividad(indicador) {
            const descripcion = indicador.nueva.trim();
            if (descripcion !== "") {
                indicador.actividades.push({ descripcion });
                indicador.nueva = "";
            }
        },

        async quitarActividad(indicador, actividad) {
            if (actividad.descripcion.trim() === "" || (await this.confirmarQuitar("¿Quitar la actividad?", actividad.descripcion))) {
                indicador.actividades = indicador.actividades.filter((otra) => otra !== actividad);
            }
        },

        // ---------- El proyecto ----------

        codigoNombre(codigo, nombre) {
            return [codigo, nombre].filter(Boolean).join(" - ");
        },

        nombreDe(lista, codigo) {
            return lista?.find((opcion) => opcion.code === codigo)?.name ?? "";
        },

        /** Desde cualquier paso, primero lleva a lo que falta o a revisar. */
        save() {
            if (!this.isUltimoPaso) {
                this.irPaso(PASOS.length);
                return;
            }
            if (!this.hayCambios) {
                Swal.fire("No hay cambios para guardar", "", "warning");
                return;
            }
            this.guardarDocumento(this.intConsecutivo > 0 ? "¿Guardar los cambios?" : "¿Guardar el proyecto?", { ...this.formulario, consecutivo: this.intConsecutivo, huella: this.strHuella });
        },

        anular() {
            this.anularDocumento("¿Anular el proyecto?", "No se puede reactivar: habrá que crearlo de nuevo.", { consecutivo: this.intConsecutivo }, this.intConsecutivo);
        },
    },
}).mount("#myapp");
