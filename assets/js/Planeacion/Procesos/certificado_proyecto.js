import Button from "../../Components/button.js";
const app = {
    components:{
        "app-button":Button,
    },
    data() {
        return {
            //Otros
            isLoading:false,

            //Modales
            isModalProyectos:false,
            isModalSolicitudes:false,
            isModalIndicadores:false,
            isModalMetas:false,
            isModalFuentes:false,

            //Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,
            selectPorPagina:25,
            arrBotones:[],
            arrData:[],

            //Filtros
            strBuscar:"",
            strCodigo:"",
            strSector:"",
            strPrograma:"",
            strTipoBusqueda:"",

            //Variables
            intConsecutivo:"",
            intValor:0,
            intSolicita:"",
            strEstado:"S",
            strObjeto:"",
            errores:[],
            arrConsecutivos:[],
            arrDetalle:[],
            arrIndicadores:[],
            arrMetas:[],
            arrFuentes:[],
            arrProyectos:[],
            objSolicitud:{codigo:"",fecha_solicitud:"",fecha_vencimiento:"",detalle:[],total:0},
            strFecha:new Date().toISOString().split("T")[0],
            
        };
    },
    mounted(){
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }
    },
    methods: {

        save:async function(){
            const vueObj = this;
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
                    vueObj.objSolicitud.fecha_certificado = vueObj.strFecha
                    vueObj.objSolicitud.consecutivo = vueObj.intConsecutivo;

                    const formData = new FormData();
                    formData.append("data",JSON.stringify(vueObj.objSolicitud));

                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueObj.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/planeacion/procesos/certificado-proyecto/ver/'+objData.id;
                            },1500);
                        }
                    }else{
                        if(objData.errores){
                            vueObj.objSolicitud = objData.errores;
                        }
                        Swal.fire("Error",objData.msg,"error");
                    }
                }
            });
        },

        getSearch:async function(intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){

            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("codigo",this.strCodigo);
            formData.append("buscar",strBuscar);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo_busqueda",tipoBusqueda);
            formData.append("buscar_sector",this.strSector);
            formData.append("buscar_programa",this.strPrograma);

            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
        },

        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                const data = objData.data;
                this.arrConsecutivos =  objData.consecutivos;
                this.objSolicitud = data.solicitud;
                this.intConsecutivo = data.consecutivo;
                this.strFecha = data.fecha;
                this.strEstado = data.estado;
                
            }else{
                window.location.href=base_url+'/planeacion/procesos/certificado-proyecto/ver/'+objData.consecutivo;
            }
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        getDetalle: async function(type,data){
            const vue = this;
            if(type=="indicadores"){
                this.arrIndicadores = data.indicadores.filter(function(e){
                    return vue.objSolicitud.proyecto.bpin == e.bpin && vue.objSolicitud.proyecto.dependencia == e.dependencia
                    && vue.objSolicitud.proyecto.seccion == e.seccion;
                });
                this.isModalIndicadores = true;
            }else if(type=="metas"){
                this.arrMetas = data.indicador.metas;
                this.isModalMetas = true;

            }else if(type=="fuentes"){
                this.arrFuentes = data.fuentes;
                
                const formData = new FormData();
                formData.append("fuentes",JSON.stringify(this.arrFuentes));
                formData.append("bpin", data.bpin);
                formData.append("indicador", data.indicador);
                formData.append("seccion", data.seccion);
                formData.append("dependencia", data.dependencia);
                formData.append("meta", data.codigo);

                this.isLoading = true;
                const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/getSaldosFuentes",{method:"POST",body:formData});
                const objData = await response.json();
                this.isLoading = false;

                this.arrFuentes = objData;
                this.isModalFuentes = true;
            }
        },

        selectItem:function ({...data},type=""){
            if(type =="solicitudes_proyecto"){
                this.objSolicitud = data;
                this.arrProyectos = data.proyectos;
                this.isModalSolicitudes = false;
            }else if(type=="proyectos"){
                this.objSolicitud.proyecto = data;
                this.objSolicitud.detalle.forEach(det => { det.indicadores_seleccionados = []; });
                this.isModalProyectos = false;
            }else if(type=="indicadores"){

                const detalle = this.objSolicitud.detalle;
                const index = detalle.findIndex(function(e){
                    return e.codigo_producto == data.codigo.substring(0,7);
                });
                detalle[index].indicador.valor_producto = data.valor_producto;
                detalle[index].indicador.codigo = data.codigo;
                detalle[index].indicador.nombre = data.nombre;
                detalle[index].indicador.unidad = data.unidad;
                detalle[index].indicador.bpin = data.bpin;
                detalle[index].indicador.fuentes = data.fuentes;
                detalle[index].indicador.actividades = data.actividades;
                detalle[index].indicador.metas = data.metas;
                detalle[index].indicador.metas_seleccionadas = [];
                detalle[index].indicador.meta = {codigo:"",nombre:""};
                detalle[index].indicador.seccion = data.seccion;
                detalle[index].indicador.dependencia = data.dependencia;

                this.isModalIndicadores = false;
            }else if(type=="metas"){
                const detalle = this.objSolicitud.detalle;
                const index = detalle.findIndex(function(e){
                    return e.indicador.codigo == data.indicador;
                });
                const producto = detalle[index];
                const indexIndicador = producto.indicadores_seleccionados.findIndex(function(e){
                    return e.codigo == data.indicador;
                });

                const indicador = producto.indicadores_seleccionados[indexIndicador];
                const metas = indicador.metas;
                const indexMeta = metas.findIndex(function(e){
                    return e.codigo == data.codigo;
                });

                const valorProducto = parseFloat(indicador.valor_producto);
                const totalProgramado = parseFloat(this.objSolicitud.proyecto.total_programado);
                const meta = metas[indexMeta];

                let cantidad = parseFloat(meta.cantidad);
                let porcentaje = cantidad == 0 ? 0 : valorProducto/totalProgramado;

                meta.bpin = indicador.bpin;
                meta.seccion = indicador.seccion;
                meta.dependencia = indicador.dependencia;
                meta.cantidad = Math.round((cantidad*porcentaje)*100)/100;
                meta.fuente =  {codigo:"",nombre:""};
                indicador.meta = meta;
                this.isModalMetas = false;
                
            }else if(type=="fuentes"){
                const detalle = this.objSolicitud.detalle;
                const index = detalle.findIndex(function(e){
                    return e.indicador.codigo == data.indicador;
                });
                const producto = detalle[index];
                const indexIndicador = producto.indicadores_seleccionados.findIndex(function(e){
                    return e.codigo == data.indicador;
                });
                const indicador = producto.indicadores_seleccionados[indexIndicador];
                const metas = indicador.metas_seleccionadas;
                const indexMeta = metas.findIndex(function(e){
                    return e.codigo == data.meta;
                });
                const meta = metas[indexMeta];
                meta['fuente'] = {
                    codigo: data.codigo,
                    nombre: data.nombre,
                    valor:0,
                    valor_programado: data.valor,
                    ptto: data.ptto
                }

                this.isModalFuentes = false;
            }
        },

        addItem:function(type="",data){
            if(type=="indicadores"){
                const arrIndicadores = data.indicadores_seleccionados;
                const indicador = data.indicador;

                if(indicador.codigo == ""){
                    Swal.fire("Atención!","Debe seleccionar un indicador","warning");
                    return false;
                }

                if(arrIndicadores.filter(function(e){return e.codigo == indicador.codigo}).length > 0){
                    Swal.fire("Atención!","Este indicador ya fue agregado, intente con otro.","warning");
                    return false;
                }
                arrIndicadores.push(JSON.parse(JSON.stringify(indicador)));
            }else if(type=="metas"){
                const metas = data.metas_seleccionadas;
                const meta = data.meta;

                if(metas.filter(function(e){return e.codigo == meta.codigo}).length > 0){
                    Swal.fire("Atención!","Esta meta ya fue agregada, intente con otro.","warning");
                    return false;
                }
                metas.push(JSON.parse(JSON.stringify(meta)));
            }else if(type="fuentes"){
                const fuentes = data.fuentes_seleccionadas;
                const fuente = JSON.parse(JSON.stringify(data.fuente));

                if(fuentes.filter(function(e){return e.codigo == fuente.codigo}).length > 0){
                    Swal.fire("Atención!","Esta fuente ya fue agregada, intente con otra.","warning");
                    return false;
                }

                if(fuente.valor <=0){
                    Swal.fire("Atención!","El valor a agregar debe ser mayor a 0.","warning");
                    return false;
                }

                if(fuente.valor > fuente.ptto.saldo){
                    Swal.fire("Atención!","El valor de la fuente no puede superar el saldo.","warning");
                    return false;
                }
                fuentes.push(fuente);
                this.changeValor(data);
            }
        },

        delItem:function(type="",data){
            if(type=="indicadores"){
                const arrIndicadores = data.data.indicadores_seleccionados;
                const indicador = data.indicador;
                const index = arrIndicadores.findIndex(function(e){ return e.codigo == indicador.codigo});
                arrIndicadores.splice(index,1);

            }else if(type=="metas"){
                const arrMetas = data.indicador.metas_seleccionadas;
                const meta = data.meta;
                const index = arrMetas.findIndex(function(e){ return e.codigo == meta.codigo});
                arrMetas.splice(index,1);

            }else if(type="fuentes"){
                const meta = data.meta;
                const fuentes = meta.fuentes_seleccionadas;
                const fuente = data.fuente;
                const index = fuentes.findIndex(function(e){ return e.codigo == fuente.codigo});

                fuentes.splice(index,1);
                this.changeValor(meta);
            }
        },

        changeValor:function(data){
            let total = 0;
            const meta = data;
            const fuentes = meta.fuentes_seleccionadas;
            const detalle = this.objSolicitud.detalle;

            for (let i = 0; i < fuentes.length; i++) {
                const e = fuentes[i];
                if( e.valor > e.ptto.saldo ){
                    Swal.fire("Atención","El valor de la fuente no puede superar el saldo","warning");
                    return false;
                }
                total+= parseFloat(e.valor);
            }

            

            meta.total_fuentes = total;

            detalle.forEach(producto => {
                const indicadores = producto.indicadores_seleccionados;
                let total = 0;
                indicadores.forEach(indicador => {
                    const metas = indicador.metas_seleccionadas;
                    metas.forEach(meta => {
                        total += parseFloat(meta.total_fuentes);
                    });
                });
                producto.valor_total = total;
            });
        },

        view:function(id){
            window.location.href=base_url+'/planeacion/procesos/certificado-proyecto/ver/'+id
        },

        changeStatus:function(id){
            const vueObject = this;
            Swal.fire({
                title:"¿Estás seguro de anular?",
                text:"Tendrás que volverlo a hacer...",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("id",id);
                    const response = await fetch(base_url+"/Planeacion/Procesos/CertificadoProyecto/changeEstado",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        vueObject.getSearch();
                        Swal.fire(objData.msg,"","success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    vueObject.getSearch();
                }
            });

        },

        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && this.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && this.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+'/planeacion/procesos/certificado-proyecto/ver/'+id;
        },

        formatMoney:function(valor){
            valor = new String(valor);
            // Separar la parte entera y decimal
            const [integerPart, decimalPart] = valor.split(".");

            // Formatear la parte entera
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
            return decimalPart !== undefined
            ? `$${formattedInteger},${decimalPart}`
            : `$${formattedInteger}`;
        },

        formatCodigo:function(codigo, patron, separador = ".") {
            let posicion = 0;
            let resultado = [];

            for (let longitud of patron) {
                resultado.push(codigo.substr(posicion, longitud));
                posicion += longitud;
            }

            return resultado.join(separador);
        }
    },
};
Vue.createApp(app).mount("#myapp");
