import { NormaConsulta } from "../../../Components/norma_consulta.js";
import { CertificadoLaboral } from "./certificado_laboral.js";

const App = Vue.createApp({
    components: { "norma-consulta": NormaConsulta, "certificado-laboral": CertificadoLaboral },
    data() {
        return {
            isLoading:false,
            isModalRubro:false,
            isModalTercero:false,
            isModalCargo:false,
            isModalFuente:false,
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            selectTipoContrato:"",
            selectFiltroVinculacion:"",
            selectTipoVinculacion:"",
            intContratoGuardado:"",
            intPorDefinir:0,
            arrVinculaciones:[],
            objNormas:{},
            arrBotones:[],
            arrConsecutivos:[],
            arrRequisitos:[],
            strCodigo:"",
            strTercero:"",
            strBuscar:"",
            txtSearchTercero:"",
            txtSearchCargo:"",
            txtSearchProyecto:"",
            txtSearchFuente:"",
            txtResultadosTerceros:0,
            txtResultadosProyectos:0,
            txtResultadosCargos:0,
            txtResultadosFuentes:0,
            txtParaSaludFuncionario:4,
            txtParaSaludEmpleador:8.5,
            txtParaPensionFuncionario:4,
            txtParaPensionEmpleador:12,
            txtParaCcf:4,
            txtParaIcbf:3,
            txtParaSena:0.5,
            txtParaInterCesantias:1,
            txtParaEsap:0.5,
            txtObligacionEmpleador:"",
            txtObligacionEmpleado:"",
            txtClausula:"",
            txtFechaIngreso:new Date().toISOString().split("T")[0],
            txtFechaEps:new Date().toISOString().split("T")[0],
            txtFechaArl:new Date().toISOString().split("T")[0],
            txtFechaAfp:new Date().toISOString().split("T")[0],
            txtFechaCesantias:new Date().toISOString().split("T")[0],
            txtFechaTerminacion:"",
            txtParagrafo :"",
            txtJornadaLvInicio:"08:00",
            txtJornadaLvFinal:"17:30",
            txtJornadaLsInicio:"08:00",
            txtJornadaLsFinal:"13:00",
            txtJornadaLdInicio:"",
            txtJornadaLdFinal:"",
            txtCuentaBancaria:"",
            txtNombreLabor:"",
            txtFormaPorcentaje:0,
            selectBancos:"00",
            selectUnidad:"-1",
            selectSeccion:"-1",
            selectCentro:"-1",
            selectJornada:"1",
            selectContrato:"",
            selectPeriodo:"",
            selectRiesgo:"",
            selectVinculacion:"T",
            selectPttoSalario:"F",
            selectPttoPagos:"F",
            selectPagoCesantias:"A",
            selectPttoPara:"F",
            selectSector:"",
            selectPrograma:"",
            selectProducto:"",
            selectIndicador:"",
            selectIdProyecto:"",
            selectSectorData:0,
            selectProgramaData:0,
            selectProductoData:0,
            selectPagoUnidad:"-1",
            selectPagoSeccion:"-1",
            selectPagoCentro:"-1",
            arrData:[],
            arrFuentes:[],
            arrFuentesCopy:[],
            arrBpimCopy:[],
            arrBpim:[],
            arrProgramas:[],
            arrSectores:[],
            arrProductos:[],
            arrUnidades:[],
            arrSecciones:[],
            arrSeccionesCopy:[],
            arrCentrosCopy:[],
            arrCentros:[],
            arrBancos:[],
            arrCargos:[],
            arrCargosCopy:[],
            arrTerceros:[],
            arrTercerosCopy:[],
            arrObligaciones:[],
            arrClausulas:[],
            arrPeriodos:[],
            arrRiesgos:[],
            arrFormasPago:[],
            terceroType:1,
            objTercero:{codigo:"",nombre:""},
            objEps:{codigo:"",nombre:"",cedulanit:""},
            objArl:{codigo:"",nombre:"",cedulanit:""},
            objAfp:{codigo:"",nombre:"",cedulanit:""},
            objFondo:{codigo:"",nombre:"",cedulanit:""},
            objCargo:{codigo:"",nombre:"",valor:0,requisitos:""},
            objFuente:{codigo:"",nombre:""},
            objProyecto:{id:"",sector:"",programa:"",producto:"",indicador:"",meta:"",bpin:"",nombre:""},
            pdfContrato:"",
            intPageVal: "",
            txtConsecutivo:0,
            txtRutaAnexo:"",
            arrSearch:[],
            arrSearchCopy:[],
            txtSearch:"",
            txtResultados:0,
            isAutomatico:0,
            txtEstado:"",
            objFiltros:{
                sectores:[],
                programas:[],
                productos:[],
            }
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 1){
            this.getData();
        }else if(intPageVal == 2){
            this.getEdit();
            // Desde el botón Certificado de Buscar.
            if(window.location.hash === "#certificado") this.showTab(7);
        }else{
            this.getSearch(1,"buscar");
        }
    },
    watch:{
        // El tipo de contrato depende de la vinculación: si solo admite uno, queda puesto.
        selectTipoVinculacion:"ajustarContrato",
        selectFiltroVinculacion:function(){
            this.selectTipoContrato = "";
        },
    },
    methods: {
        storageUrl: (...args) => window.storageUrl(...args),
        getData: async function(){
            this.isLoading = true;
            const response = await fetch(base_url+"/GestionHumana/Procesos/Contratos/ContratosLaborales/ContratosLaborales/initialData");
            const objData = await this.leer(response);
            if(!objData) return;

            this.arrBancos = objData.bancos;
            this.arrCentros = objData.centros;
            this.arrSecciones = objData.secciones;
            this.arrUnidades = objData.unidades;
            this.arrPeriodos = objData.periodos;
            this.arrRiesgos = objData.riesgos;
            this.arrRequisitos = objData.requisitos;
            this.setVinculaciones(objData);
            this.selectRiesgo = this.arrRiesgos[0].codigo;
            this.selectPeriodo = this.arrPeriodos[0].codigo;
            this.arrObligaciones.push(
                {"type":1,"value":"Pagar en la forma pactada el monto equivalente a la remuneración."},
                {"type":1,"value":"Realizar la afiliación y correspondiente aporte a parafiscales."},
                {"type":1,"value":"Dotar al TRABAJADOR de los elementos de trabajo necesarios para el correcto desempeño de la gestión contratada."},
                {"type":1,"value":"Las obligaciones especiales enunciadas en los artículos 56 y 57 del Código Sustantivo del Trabajo."},
                {"type":2,"value":"Cumplir a cabalidad con el objeto del contrato, en la forma convenida."},
                {"type":2,"value":"Las obligaciones especiales enunciadas en los artículos 56 y 58 del Código Sustantivo del Trabajo."},
            )
            this.arrClausulas.push(
                {
                    "clausula":"Terminación unilateral del contrato. El presente contrato se podrá terminar unilateralmente y sin indemnización alguna, por cualquiera de las partes, siempre y cuando se configure algunas de las situaciones previstas en el artículo 62 del Código Sustantivo del Trabajo o haya incumplimiento grave de alguna cláusula prevista en el contrato de trabajo. Se considera incumplimiento grave el desconocimiento de las obligaciones o prohibiciones previstas en el contrato",
                    "paragrafo":"",
                },
                {
                    "clausula":"Este contrato ha sido redactado estrictamente de acuerdo con la ley y la jurisprudencia y será interpretado de buena fe y en consonancia con el Código Sustantivo del Trabajo  cuyo objeto, definido en su artículo 1º, es lograr la justicia en las relaciones entre empleadores y trabajadores dentro de un espíritu de coordinación económica y equilibrio social.",
                    "paragrafo":"",
                },
                {
                    "clausula":"El presente contrato reemplaza en su integridad y deja sin efecto alguno cualquiera otro contrato verbal o escrito celebrado por las partes con anterioridad. Las modificaciones que se acuerden al presente contrato se anotarán a continuación de su texto.",
                    "paragrafo":""
                }
            );
            this.isLoading = false;
        },
        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/GestionHumana/Procesos/Contratos/ContratosLaborales/ContratosLaborales/getEdit",{method:"POST",body:formData});
            const objData = await this.leer(response);
            if(!objData) return;
            if(objData.status){
                const data = objData.data;
                this.arrCentros = objData.centros;
                this.arrSecciones = objData.secciones;
                this.arrUnidades = objData.unidades;
                this.arrPeriodos = objData.periodos;
                this.arrRiesgos = objData.riesgos;
                this.arrRequisitos = objData.requisitos;
                this.txtResultadosCargos = this.arrCargosCopy.length;
                this.txtResultadosTerceros = this.arrTercerosCopy.length;
                this.arrConsecutivos = Array.from(new Set(objData.consecutivos.map(e=>{return JSON.stringify(e)}))).map(e=>{return JSON.parse(e)});
                this.txtConsecutivo = codigo;
                this.txtCuentaBancaria = data.cuenta;
                this.txtEstado = data.estado;
                this.intContratoGuardado = parseInt(data.tipo);
                this.selectContrato = this.intContratoGuardado;
                this.setVinculaciones(objData);
                this.selectTipoVinculacion = data.tipo_vinculacion;
                this.selectPeriodo = data.periodo;
                this.txtFechaIngreso = data.fecha_inicial;
                this.txtFechaTerminacion = (data.fecha_final ?? "").startsWith("0000") ? "" : data.fecha_final ?? "";
                this.ajustarContrato();
                this.txtRutaAnexo = data.anexo;
                this.arrObligaciones = data.contrato.obligaciones;
                this.arrClausulas = data.contrato.clausulas;
                this.selectPeriodo = data.periodo;
                this.selectBancos = data.banco;
                this.selectJornada = data.jornada.jornada;
                this.objTercero = {codigo:data.tercero,nombre:data.nombre_tercero,direccion:data.direccion,tipodoc:data.tipodoc,cuentas:data.cuentas};
                this.terceroType=1;

                this.objTercero = data.tercero;

                if(data.cargo != null){
                    this.objCargo = data.cargo;
                }else{
                    this.objCargo = {codigo:"",nombre:"",valor:0,requisitos:[]}
                }

                this.objEps = data.seguridad.tercero_eps;
                this.objArl = data.seguridad.tercero_arl;
                this.objAfp = data.seguridad.tercero_afp;
                this.objFondo = data.seguridad.tercero_fondo;
                
                if(data.ptto.indicador != "" && data.ptto.proyecto != null){
                    this.objFuente = data.ptto.fuente;
                    let proyecto = data.ptto.proyecto;
                    this.objProyecto.sector = proyecto.sector;
                    this.objProyecto.programa = proyecto.programa;
                    this.objProyecto.producto = proyecto.producto;
                    this.objProyecto.indicador = proyecto.indicador;
                    this.objProyecto.bpin = proyecto.codigo;
                    this.objProyecto.id = proyecto.id;
                    this.objProyecto.meta = proyecto.meta;
                    this.objProyecto.nombre = proyecto.nombre;
                }

                this.txtJornadaLvInicio = data.jornada.horario.inicio;
                this.txtJornadaLvFinal = data.jornada.horario.final;
                this.txtJornadaLsInicio = data.jornada.horario.inicio_sabado;
                this.txtJornadaLsFinal = data.jornada.horario.final_sabado;
                this.txtJornadaLdInicio = data.jornada.horario.inicio_domingo;
                this.txtJornadaLdFinal = data.jornada.horario.final_domingo;
                this.isAutomatico = parseInt(data.automatico);
                this.selectVinculacion = data.ptto.vinculacion;
                this.selectPttoSalario = data.ptto.ptto_salario;
                this.selectPttoPagos = data.ptto.ptto_pago;
                this.selectPttoPara = data.ptto.ptto_para;
                this.selectUnidad = data.ptto.unidad_id;
                this.selectSeccion = data.ptto.seccion_id;
                this.selectCentro = data.ptto.cc_id;
                this.selectPagoCesantias = data.seguridad.cesantias;
                this.selectRiesgo = data.seguridad.riesgo_id;
                this.txtParaPensionFuncionario = parseFloat(data.seguridad.pension);
                this.txtParaSaludFuncionario = parseFloat(data.seguridad.salud);

                this.txtFechaEps = data.seguridad.fecha_eps;
                this.txtFechaArl = data.seguridad.fecha_arl;
                this.txtFechaAfp = data.seguridad.fecha_afp;
                this.txtFechaCesantias = data.seguridad.fecha_fondo;
                this.txtEstado = data.estado;
                const arrFormasPago = [];
                data.ptto_pagos.forEach(p => {
                    arrFormasPago.push({
                        unidad:[...app.arrUnidades].filter(function(e){return e.codigo == p.unidad })[0],
                        seccion:[...app.arrSecciones].filter(function(e){return e.codigo == p.seccion })[0],
                        centro:[...app.arrCentros].filter(function(e){return e.codigo == p.centro })[0],
                        porcentaje:p.porcentaje,
                    });
                });
                this.arrFormasPago = arrFormasPago;
            }else{
                window.location.href=base_url+'/gestion-humana/procesos/contratos/contratos-laborales/ver/'+objData.consecutivo;
            }
            this.isLoading = false;
        },

        getSearch:async function (intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo_contrato",this.selectTipoContrato);
            formData.append("tipo_vinculacion",this.selectFiltroVinculacion);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("codigo",this.strCodigo);
            formData.append("tipo",tipoBusqueda);
            formData.append("tercero",this.strTercero);
            formData.append("sector",this.selectSector);
            formData.append("programa",this.selectPrograma);
            formData.append("producto",this.selectProducto);
            formData.append("indicador",this.selectIndicador);
            formData.append("id_proyecto",this.selectIdProyecto);
            formData.append("buscar",strBuscar);
            this.isLoading = true;
            const response = await fetch(base_url+"/GestionHumana/Procesos/Contratos/ContratosLaborales/ContratosLaborales/getSearch",{method:"POST",body:formData});
            const objData = await this.leer(response);
            if(!objData) return;
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            if(objData.vinculaciones){
                this.setVinculaciones(objData);
                this.intPorDefinir = objData.por_definir;
            }

            if(tipoBusqueda == "terceros" && inputBusqueda != ""){
                if(this.arrData.length > 0){
                    let data = this.arrData[0];
                    data.codigo = data.cedulanit;
                    if(this.terceroType==1){
                        this.objTercero = data;
                    }else if(this.terceroType==2){
                        this.objEps = data;
                    }else if(this.terceroType==3){
                        this.objArl = data;
                    }else if(this.terceroType==4){
                        this.objAfp = data;
                    }else if(this.terceroType==5){
                        this.objFondo = data;
                    }
                }else{this.objTercero = {nombre:"",codigo:""}}
            }else if(tipoBusqueda == "cargos" && inputBusqueda != ""){
                if(this.arrData.length > 0){
                    let data = this.arrData[0];
                    data.codigo = data.cedulanit;
                    this.objCargo = data;
                }else{this.objCargo = {nombre:"",codigo:""}}
            }else if(tipoBusqueda == "fuentes" && inputBusqueda != ""){
                if(this.arrData.length > 0){
                    let data = this.arrData[0];
                    this.objFuente = data;
                }else{this.objFuente = {nombre:"",codigo:""}}
            }
            if(tipoBusqueda == "rubros"){
                this.objFiltros = {
                    sectores:objData.sectores,
                    programas:objData.programas,
                    productos:objData.productos,
                }
            }
            this.getBotones();
        },

        // La respuesta del servidor, o null si no se puede usar: ya le avisó al usuario.
        leer:async function(response){
            const objData = await response.json().catch(()=>({ actualizar:true, msg:"No se pudo cargar la información. Inténtelo de nuevo." }));
            if(!objData.actualizar) return objData;
            this.isLoading = false;
            Swal.fire("Atención",objData.msg,"warning");
            return null;
        },

        setVinculaciones:function(objData){
            this.arrVinculaciones = objData.vinculaciones;
            this.objNormas = objData.normas;
        },

        ajustarContrato:function(){
            if(this.contratoFijado){
                const sinContrato = this.arrContratosVinculacion.length === 1 && this.arrContratosVinculacion[0].codigo === 0;
                this.selectContrato = sinContrato ? 0 : this.intContratoGuardado;
            }else if(this.arrContratosVinculacion.length === 1){
                this.selectContrato = this.arrContratosVinculacion[0].codigo;
            }else if(!this.arrContratosVinculacion.some(e=>e.codigo === this.selectContrato)){
                this.selectContrato = "";
            }
        },

        // El servidor vuelve a revisarlo, con el máximo de años de cada contrato.
        contratoCompleto:function(){
            let msg = "";
            if(this.escogeContrato && this.selectContrato === "") msg = "Escoja el tipo de contrato.";
            else if(this.exigeTerminacion && !this.contratoFijado && !this.txtFechaTerminacion) msg = "El contrato es a término fijo: escriba la fecha de terminación.";
            else if(this.muestraTerminacion && this.txtFechaTerminacion && this.txtFechaTerminacion < this.txtFechaIngreso) msg = "La fecha de terminación no puede ser menor a la de ingreso.";
            if(msg) Swal.fire("Atención",msg,"warning");
            return msg === "";
        },

        nombreVinculacion:function(codigo){
            return this.arrVinculaciones.find(e=>e.codigo === codigo)?.nombre ?? "";
        },

        verContrato:function(id){
            window.location.href = base_url+"/gestion-humana/procesos/contratos/contratos-laborales/ver/"+id;
        },

        verPorDefinir:function(){
            this.strCodigo = "";
            this.strTercero = "";
            this.strBuscar = "";
            this.selectTipoContrato = "";
            this.selectFiltroVinculacion = "sin";
            this.getSearch(1,"buscar");
        },

        cambiarVinculacion:async function(contrato,event){
            const select = event.target;
            const formData = new FormData();
            formData.append("consecutivo",contrato.id);
            formData.append("tipo_vinculacion",select.value);
            this.isLoading = true;
            const response = await fetch(base_url+"/GestionHumana/Procesos/Contratos/ContratosLaborales/ContratosLaborales/saveVinculacion",{method:"POST",body:formData});
            const objData = await this.leer(response);
            if(!objData){
                select.value = contrato.tipo_vinculacion;
                return;
            }
            this.isLoading = false;
            if(objData.status){
                contrato.tipo_vinculacion = select.value;
                // El de un renovado es el de la renovación: aquí solo deja de aplicar.
                if(contrato.estado != "renovado" || objData.contrato == "No aplica") contrato.tipo = objData.contrato;
                this.intPorDefinir = objData.por_definir;
            }else{
                select.value = contrato.tipo_vinculacion;
                Swal.fire("Atención",objData.msg,"warning");
            }
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        save:async function(){
            let arrDescuentosNomina = [];
            if(this.objTercero.codigo == ""){
                Swal.fire("Atención","Debe asignar el tercero.","warning");
                return false;
            }
            if(this.txtConsecutivo == 0 && this.selectTipoVinculacion == ""){
                Swal.fire("Atención","Escoja el tipo de vinculación.","warning");
                return false;
            }
            if(!this.contratoCompleto()) return false;
            if(this.selectVinculacion =="" || this.selectPttoSalario =="" || this.selectPttoPagos == "" || this.selectUnidad == "-1"
                || this.selectSeccion == "-1" || this.selectCentro == "-1" || this.selectPttoPara == ""){
                Swal.fire("Atención","Todos los campos de afectación presupuestal son obligatorios.","warning");
                return false;
            }

            if(this.selectPttoSalario == "I"){
                if(this.objProyecto.id ==""){
                    Swal.fire("Atención","Debe seleccionar el proyecto.","warning");
                    return false;
                }
                if(this.objFuente.codigo ==""){
                    Swal.fire("Atención","Debe seleccionar la fuente .","warning");
                    return false;
                }
            }
            if(this.txtConsecutivo == 0){
                if(this.txtCuentaBancaria == ""){
                    Swal.fire("Atención","Debe seleccionar la cuenta bancaria.","warning");
                    return false;
                }
                if(this.objCargo.codigo == ""){
                    Swal.fire("Atención","Debe asignar el cargo.","warning");
                    return false;
                }

                if(app.arrObligaciones.length == 0){
                    Swal.fire("Atención","Debe asignar las obligaciones del empleado y empleador.","warning");
                    return false;
                }
            }
            const obj = {
                fecha_ingreso:this.txtFechaIngreso,
                fecha_terminacion:this.muestraTerminacion ? this.txtFechaTerminacion : "",
                labor:this.txtNombreLabor,
                contrato:this.selectContrato,
                periodo:app.selectPeriodo,
                cuenta_bancaria:{
                    banco: this.selectBancos,
                    numero:this.txtCuentaBancaria
                },
                cargo:this.objCargo,
                tercero:this.objTercero,
                jornada:this.selectJornada,
                horario:{
                    inicio:app.txtJornadaLvInicio,
                    final:app.txtJornadaLvFinal,
                    inicio_sabado:app.txtJornadaLsInicio,
                    final_sabado:app.txtJornadaLsFinal,
                    inicio_domingo:app.txtJornadaLdInicio,
                    final_domingo:app.txtJornadaLdFinal
                },
                obligaciones:this.arrObligaciones.filter(function(e){return e.value != ""}),
                clausulas:this.arrClausulas.filter(function(e){return e.clausula != ""}),
            }

            Swal.fire({
                title:"¿Estás segur@ de guardar?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí, guardar",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("action","save");
                    formData.append("data",JSON.stringify(obj));
                    formData.append("pdf",app.pdfContrato);
                    formData.append("consecutivo",app.txtConsecutivo);
                    formData.append("automatico",app.selectContrato === 2 && app.isAutomatico ? 1 : 0);
                    formData.append("descuentos",JSON.stringify(arrDescuentosNomina));
                    formData.append("forma_pago",JSON.stringify(app.arrFormasPago));
                    formData.append("tipo_vinculacion",app.selectTipoVinculacion);
                    formData.append("vinculacion",app.selectVinculacion);
                    formData.append("ptto_salario",app.selectPttoSalario);
                    formData.append("ptto_pagos",app.selectPttoPagos);
                    formData.append("ptto_para",app.selectPttoPara);
                    formData.append("fuente",app.objFuente.codigo);
                    formData.append("id_bpin",app.objProyecto.id);
                    formData.append("indicador",app.objProyecto.indicador);
                    formData.append("meta",app.objProyecto.meta);
                    formData.append("ptto_para",app.selectPttoPara);
                    formData.append("unidad",app.selectUnidad);
                    formData.append("seccion",app.selectSeccion);
                    formData.append("centro",app.selectCentro);
                    formData.append("tercero_eps",app.objEps.cedulanit);
                    formData.append("tercero_arl",app.objArl.cedulanit);
                    formData.append("tercero_afp",app.objAfp.cedulanit);
                    formData.append("tercero_fondo",app.objFondo.cedulanit);
                    formData.append("fecha_eps",app.txtFechaEps);
                    formData.append("fecha_arl",app.txtFechaArl);
                    formData.append("fecha_afp",app.txtFechaAfp);
                    formData.append("fecha_fondo",app.txtFechaCesantias);
                    formData.append("cesantias",app.selectPagoCesantias);
                    formData.append("riesgo",app.selectRiesgo);
                    formData.append("salud",app.txtParaSaludFuncionario);
                    formData.append("pension",app.txtParaPensionFuncionario);
                    app.isLoading = true;
                    const response = await fetch(base_url+"/GestionHumana/Procesos/Contratos/ContratosLaborales/ContratosLaborales/save",{method:"POST",body:formData});
                    const objData = await app.leer(response);
                    if(!objData) return;
                    app.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && app.txtConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/gestion-humana/procesos/contratos/contratos-laborales/ver/'+objData.id;
                            },1500);
                        }else{
                            app.getEdit();
                        }
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        selectTipoPtto:function(){
            if(this.selectPttoSalario == "F"){
                this.selectPttoPara = "F";
                this.selectPttoPagos = "F";
            }
            if(this.selectPttoSalario == "G" || this.selectPttoPara == "G" || this.selectPttoPagos == "G"){
                this.selectPttoPara = "G";
                this.selectPttoPagos = "G";
                this.selectPttoSalario = "G";
            }
        },

        selectItem:function ({...data},type=""){
            if(type =="tercero"){
                data.codigo = data.cedulanit;
                if(this.terceroType==1){
                    this.objTercero = data;
                }else if(this.terceroType==2){
                    this.objEps = data;
                }else if(this.terceroType==3){
                    this.objArl = data;
                }else if(this.terceroType==4){
                    this.objAfp = data;
                }else if(this.terceroType==5){
                    this.objFondo = data;
                }
                this.isModalTercero = false;
            }else if(type =="cargos"){
                this.getSearch(1,"terceros",data.cedulanit);
                this.objCargo = data;
                this.isModalCargo = false;
            }else if(type=="proyecto"){
                if(data.fuente!=""){
                    this.objFuente.codigo = data.fuente;
                    this.objFuente.nombre = data.nombre_fuente;
                }
                this.objProyecto.sector = data.sector;
                this.objProyecto.programa = data.programa;
                this.objProyecto.producto = data.producto;
                this.objProyecto.indicador = data.indicador;
                this.objProyecto.bpin = data.codigo;
                this.objProyecto.id = data.id;
                this.objProyecto.nombre = data.nombre;
                this.objProyecto.meta = data.meta;
                this.isModalRubro = false;
            }else if(type=="fuente"){
                this.objFuente = data;
                this.isModalFuente = false;
            }
        },

        addObligacion:function(type=1){
            if((type==2 && this.txtObligacionEmpleado == "") || (type==1 && this.txtObligacionEmpleador == "")){
                Swal.fire("Atención","El campo no puede estar vacio.","warning");
                return false;
            }
            let obligacion = type == 1 ? this.txtObligacionEmpleador : this.txtObligacionEmpleado
            this.arrObligaciones.push({"type":type,"value":obligacion});
            this.txtObligacionEmpleador = type == 1 ? "" : this.txtObligacionEmpleador;
            this.txtObligacionEmpleado = type == 2 ? "" : this.txtObligacionEmpleado;
        },

        delItem:function(index,type=1){
            if(type==1){
                this.arrObligaciones.splice(index,1);
            }else if(type==2){
                this.arrClausulas.splice(index,1);
            }else if(type==3){
                this.arrFormasPago.splice(index,1);
            }
        },

        addClausula:function(){
            if(this.txtClausula == ""){
                Swal.fire("Atención","El campo no puede estar vacio.","warning");
                return false;
            }
            this.arrClausulas.push({
                "clausula":this.txtClausula,
                "paragrafo":this.txtParagrafo
            });
            this.txtClausula = "";
            this.txtParagrafo = "";
        },

        addFormaPago:function(){
            this.totalFormaPorcentaje = parseFloat(this.totalFormaPorcentaje);
            this.txtFormaPorcentaje = parseFloat(this.txtFormaPorcentaje);
            const arr = this.arrFormasPago.filter(function(e){
                return e.unidad.codigo == app.selectPagoUnidad && e.seccion.codigo == app.selectPagoSeccion
                && e.centro.codigo == app.selectPagoCentro;
            });
            if(this.selectPagoUnidad < 0 || this.selectPagoSeccion < 0 || this.selectPagoCentro < 0){
                Swal.fire("Atención!","Seleccione la forma de pago","warning");
                return false;
            }
            if(this.txtFormaPorcentaje == "" || this.txtFormaPorcentaje <= 0){
                Swal.fire("Atención!","El porcentaje debe ser mayor a 0%","warning");
                return false;
            }
            if(this.txtFormaPorcentaje > 100){
                Swal.fire("Atención!","El porcentaje no puede ser mayor a 100%","warning");
                return false;
            }
            if(this.totalFormaPorcentaje+this.txtFormaPorcentaje > 100){
                Swal.fire("Atención!","El porcentaje total supera el 100%","warning");
                return false;
            }
            if(arr.length > 0){
                Swal.fire("Atención!","Esta forma de pago ya ha sido agregada, intente con otra.","warning");
                return false;
            }
            this.arrFormasPago.push({
                unidad:[...app.arrUnidades].filter(function(e){return e.codigo == app.selectPagoUnidad })[0],
                seccion:[...app.arrSecciones].filter(function(e){return e.codigo == app.selectPagoSeccion })[0],
                centro:[...app.arrCentros].filter(function(e){return e.codigo == app.selectPagoCentro })[0],
                porcentaje:app.txtFormaPorcentaje,
            });
        },

        changeCuenta:function(){
            this.txtCuentaBancaria = JSON.parse(JSON.stringify([...this.objTercero.cuentas.filter(e=>e.codigo == app.selectBancos)][0].cuenta));
        },

        exportData:function(){
            if(this.selectTipoVinculacion && this.selectContrato === 0){
                Swal.fire("Atención","Este tipo de vinculación no tiene contrato de trabajo para descargar.","warning");
                return false;
            }
            if(!this.contratoCompleto()) return false;
            if(this.txtCuentaBancaria == ""){
                Swal.fire("Atención","Debe escribir la cuenta bancaria.","warning");
                return false;
            }
            if(this.objCargo.codigo == ""){
                Swal.fire("Atención","Debe asignar el cargo.","warning");
                return false;
            }
            if(this.objTercero.codigo == ""){
                Swal.fire("Atención","Debe asignar el tercero.","warning");
                return false;
            }
            if(app.arrObligaciones.length == 0){
                Swal.fire("Atención","Debe asignar las obligaciones del empleado y empleador.","warning");
                return false;
            }
            let obj = {
                fecha_ingreso:this.txtFechaIngreso,
                fecha_terminacion:this.muestraTerminacion ? this.txtFechaTerminacion : "",
                labor:this.txtNombreLabor,
                contrato:this.selectContrato,
                periodo:this.arrPeriodos.filter(e=>{return e.codigo == app.selectPeriodo})[0],
                cuenta_bancaria:{
                    banco: this.arrBancos.filter(e=>{return e.codigo == app.selectBancos})[0],
                    numero:app.txtCuentaBancaria
                },
                cargo:this.objCargo,
                tercero:this.objTercero,
                jornada:this.selectJornada,
                horario:{
                    inicio:this.formatAMPM(app.txtJornadaLvInicio),
                    final:this.formatAMPM(app.txtJornadaLvFinal),
                    inicio_sabado:this.formatAMPM(app.txtJornadaLsInicio),
                    final_sabado:this.formatAMPM(app.txtJornadaLsFinal),
                    inicio_domingo:this.formatAMPM(app.txtJornadaLdInicio),
                    final_domingo:this.formatAMPM(app.txtJornadaLdFinal)
                },
                obligaciones:this.arrObligaciones.filter(function(e){return e.value != ""}),
                clausulas:this.arrClausulas.filter(function(e){return e.clausula != ""}),
            }
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            form.action=base_url+"/gestion-humana/procesos/contratos/contratos-laborales/pdf";

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("action","pdf");
            addField("data",JSON.stringify(obj));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        uploadFile:function(element){
            this.pdfContrato = element.target.files[0];
        },

        formatNum: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },

        showTab:function(tab){
            let tabs = this.$refs.rTabs.children;
            let tabsContent = this.$refs.rTabsContent.children;
            for (let i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove("active");
                tabsContent[i].classList.remove("active")
            }
            tabs[tab-1].classList.add("active");
            tabsContent[tab-1].classList.add("active")
        },

        formatAMPM:function(date) {
            const arrDate = date.split(":");
            let hours = parseInt(arrDate[0]);
            let minutes = parseInt(arrDate[1]);
            let ampm = hours >= 12 ? 'pm' : 'am';
            hours = hours % 12;
            hours = hours ? hours : 12; // the hour '0' should be '12'
            minutes = minutes < 10 ? '0'+minutes : minutes;
            let strTime = hours + ':' + minutes + ' ' + ampm;
            return strTime;
        },

        nextItem:function(type){
            let id = this.txtConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
           window.location.href=base_url+'/gestion-humana/procesos/contratos/contratos-laborales/ver/'+id;
        },
    },
    computed:{
        // Sin vinculación, o con el contrato renovado, el tipo de contrato no se cambia aquí.
        contratoFijado:function(){
            return this.selectTipoVinculacion === "" || this.txtEstado === "RENOVADO";
        },
        arrContratosVinculacion:function(){
            return this.arrVinculaciones.find(e=>e.codigo === this.selectTipoVinculacion)?.contratos ?? [];
        },
        arrTiposContrato:function(){
            return this.contratoFijado ? this.arrVinculaciones[0]?.contratos ?? [] : this.arrContratosVinculacion;
        },
        escogeContrato:function(){
            return !this.contratoFijado && this.arrContratosVinculacion.length > 1;
        },
        exigeTerminacion:function(){
            return this.selectContrato === 2 || this.selectContrato === 4;
        },
        muestraTerminacion:function(){
            return this.exigeTerminacion || (this.selectContrato === 0 && this.selectTipoVinculacion !== "");
        },
        ayudaContrato:function(){
            return this.arrTiposContrato.find(e=>e.codigo === this.selectContrato)?.ayuda ?? "";
        },
        arrFiltroContrato:function(){
            const codigo = this.selectFiltroVinculacion === "sin" ? "" : this.selectFiltroVinculacion;
            const contratos = this.selectFiltroVinculacion === "" ? this.arrVinculaciones[0]?.contratos : this.arrVinculaciones.find(e=>e.codigo === codigo)?.contratos;
            return (contratos ?? []).filter(e=>e.codigo !== 0 && e.codigo !== 3);
        },
        ayudaVinculacion:function(){
            return this.arrVinculaciones.find(e=>e.codigo === this.selectTipoVinculacion)?.ayuda ?? "";
        },
        filteredPagoSecciones:function(){
            return this.arrSecciones.filter(e=>e.unidad == app.selectPagoUnidad)
        },
        filteredPagoCentros:function(){
            return this.arrCentros.filter(e=>e.seccion == app.selectPagoSeccion);
        },
        filteredSecciones:function(){
            return this.arrSecciones.filter(e=>e.unidad == app.selectUnidad)
        },
        filteredCentros:function(){
            return this.arrCentros.filter(e=>e.seccion == app.selectSeccion);
        },
        totalFormaPorcentaje:function(){
            let total = 0;
            this.arrFormasPago.forEach(e => { total+=parseFloat(e.porcentaje); });
            return total;
        }
    }
});

const app = App.mount("#myapp");
