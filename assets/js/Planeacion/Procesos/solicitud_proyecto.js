/**
 * Planeación > Solicitud de proyecto: Crear y Ver
 * (docs/es/planeacion/solicitud-proyecto.md). Cada proyecto muestra los
 * recursos que tiene en el banco en el año de la solicitud; se piden los que
 * tengan un valor escrito.
 */
import { ymd } from "../../utils/buscador.js";
import { enMiles, formatNumber, parseNumber, round2 } from "../../Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_comun.js";
import { cicloComun } from "./ciclo_comun.js";

const urlBase = base_url + "/planeacion/procesos/solicitud-proyecto/";

const llave = (recurso) => [recurso.indicador, recurso.meta, recurso.fuente, recurso.medio_pago].join("|");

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
    mixins: [cicloComun(urlBase)],
    data() {
        return {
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
        /** Lo pedido que supera lo que queda por certificar: aquí solo se avisa. */
        excedidos() {
            return this.arrProyectos.flatMap((proyecto) => proyecto.indicadores.flatMap((indicador) => indicador.renglones)).filter((renglon) => this.excede(renglon)).length;
        },
        fueraDelBanco() {
            return this.isEditable && this.arrProyectos.some((proyecto) => proyecto.indicadores.some((indicador) => indicador.renglones.some((renglon) => !renglon.enBanco && parseNumber(renglon.valor) > 0)));
        },
        requisitos() {
            const conValor = this.arrProyectos.flatMap((proyecto) => proyecto.indicadores).filter((indicador) => this.totalIndicador(indicador) > 0);
            const requisitos = [
                { nombre: "Fecha", listo: this.strFecha !== "" },
                { nombre: "Área que solicita", listo: this.intSolicita !== "" },
                { nombre: "Objeto", listo: this.strObjeto.trim() !== "" },
                { nombre: "Proyecto", listo: this.arrProyectos.length > 0 },
                { nombre: "Valor en cada proyecto", listo: this.arrProyectos.length > 0 && this.arrProyectos.every((proyecto) => this.totalProyecto(proyecto) > 0) },
                { nombre: "Actividades de cada indicador con valor", listo: conValor.length > 0 && conValor.every((indicador) => indicador.actividades.length > 0 && indicador.actividades.every((actividad) => actividad.descripcion.trim() !== "")) },
            ];
            if (this.fueraDelBanco) {
                requisitos.push({ nombre: "Quitar los recursos que no están en el banco", listo: false });
            }
            if (this.arrFuturas.length > 0) {
                requisitos.push({
                    nombre: "Acuerdo, año y valor de las vigencias futuras",
                    listo: this.strAcuerdo.trim() !== "" && this.arrFuturas.every((futura) => /^\d{4}$/.test(futura.vigencia) && futura.vigencia > this.strFecha.slice(0, 4) && parseNumber(futura.valor) > 0),
                });
            }
            return requisitos;
        },
        pendiente() {
            const escrita = this.arrProyectos.some((proyecto) => proyecto.indicadores.some((indicador) => indicador.nueva.trim() !== ""));
            return [
                escrita ? "Hay una actividad escrita que no se ha agregado." : "",
                this.excedidos > 0 ? "Hay valores mayores que lo disponible: así no se podrá certificar." : "",
            ].filter(Boolean).join(" ");
        },
        urlCertificado() {
            const certificado = base_url + "/planeacion/procesos/certificado-proyecto/";
            return this.objCertificado ? `${certificado}ver/${this.objCertificado.consecutivo}/${this.objCertificado.vigencia}` : `${certificado}crear?solicitud=${this.intConsecutivo}`;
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
            this.arrProyectos.forEach((proyecto) => this.abrirIndicadores(proyecto));
            this.marcarGuardado();
        },

        releer() {
            return this.abrir(this.intConsecutivo);
        },

        /** Quedan abiertos los indicadores con valor, o todos si son pocos. */
        abrirIndicadores(proyecto) {
            const abiertos = proyecto.indicadores.filter((indicador) => proyecto.indicadores.length <= 2 || this.totalIndicador(indicador) > 0).map((indicador) => this.panel(proyecto, indicador));
            this.arrAbiertos = [...new Set([...this.arrAbiertos, ...abiertos])];
        },

        panel(proyecto, indicador) {
            return proyecto.id + "|" + indicador.codigo;
        },

        abrirProyectos() {
            if (this.strFecha === "") {
                Swal.fire("Falta la fecha", "Los recursos dependen del año de la solicitud.", "warning");
                return;
            }
            this.abrirModal("proyectos");
            this.buscarProyectos(1);
        },

        buscarProyectos(pagina) {
            this.buscarModal("proyectos", pagina, { fecha: this.strFecha });
        },

        async leerRecursos(id) {
            const objData = await this.post("recursos", { proyecto: id, fecha: this.strFecha });
            if (!objData.status) {
                Swal.fire("Error", objData.msg, "error");
                return null;
            }
            return objData.data;
        },

        async elegirProyecto(fila) {
            if (this.arrProyectos.some((proyecto) => proyecto.id === fila.id)) {
                Swal.fire("El proyecto ya está en la solicitud", "Escriba el valor en sus recursos.", "warning");
                return;
            }
            const recursos = await this.leerRecursos(fila.id);
            if (recursos === null) {
                return;
            }
            const proyecto = { ...fila, indicadores: porIndicador(recursos, [], []) };
            this.arrProyectos.push(proyecto);
            this.abrirIndicadores(proyecto);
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
                this.abrirIndicadores(proyecto);
            }
            this.strVigencia = vigencia;
        },

        escribirValor(renglon, evento) {
            renglon.valor = enMiles(evento);
        },

        excede(renglon) {
            const valor = parseNumber(renglon.valor);
            return this.isEditable && renglon.disponible !== null && valor > 0 && valor > round2(renglon.disponible);
        },

        /** En consulta solo se ven los recursos pedidos. */
        renglonesVisibles(indicador) {
            return this.isEditable ? indicador.renglones : indicador.renglones.filter((renglon) => parseNumber(renglon.valor) > 0);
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

        async quitarActividad(indicador, actividad) {
            if (await this.confirmarQuitar("¿Quitar la actividad?", actividad.descripcion)) {
                indicador.actividades = indicador.actividades.filter((otra) => otra !== actividad);
            }
        },

        agregarFutura() {
            const ultima = this.arrFuturas.at(-1)?.vigencia || this.strFecha.slice(0, 4);
            this.arrFuturas.push({ vigencia: String(Number(ultima) + 1), sector: "", fuente: "", proyecto: this.arrProyectos[0]?.bpin ?? "", valor: "" });
        },

        save() {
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
