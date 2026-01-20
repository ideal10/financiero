import Button from "../../Components/button.js";
const app = {
    components:{
        "app-button":Button,
    },
    data() {
        return {
            vue:"",
            //Otros
            isLoading:false,

            //Modales
            isModalBancoProyectos:false,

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
            intTotal:0,
            intSolicita:"",
            strEstado:"S",
            strObjeto:"",
            errores:[],
            arrConsecutivos:[],
            arrDetalle:[],
            arrAreas:[],
            arrProgramas:[],
            arrSectores:[],
            objSector:{codigo:"",nombre:"",plan:""},
            objPrograma:{codigo:"",nombre:"",codigo_subprograma:"",nombre_subprograma:""},
            objProducto:{codigo:"",nombre:""},
            objProyecto:{},
            strFecha:new Date().toISOString().split("T")[0],
            strFechaVencimiento:"",
            strSector:"",
            strPrograma:"",
            
        };
    },
    mounted(){
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }else{
            this.getData();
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
                    const obj = {
                        consecutivo:vueObj.intConsecutivo,
                        pdt:vueObj.objSector.pdt_id,
                        sector:vueObj.objSector.codigo,
                        programa:vueObj.objPrograma.codigo,
                        fecha_solicitud:vueObj.strFecha,
                        fecha_vencimiento: vueObj.strFechaVencimiento,
                        solicita:vueObj.intSolicita,
                        objeto:vueObj.strObjeto,
                        detalle:vueObj.arrDetalle,
                        total:vueObj.totalValor,
                    }

                    const formData = new FormData();
                    formData.append("data",JSON.stringify(obj));

                    vueObj.isLoading = true;
                    const response = await fetch(base_url+"/Planeacion/Procesos/SolicitudProyecto/guardar",{method:"POST",body:formData});
                    const objData = await response.json();
                    vueObj.isLoading = false;

                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && vueObj.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/planeacion/procesos/solicitud-proyecto/ver/'+objData.id;
                            },1500);
                        }
                    }else{
                        if(objData.errores){
                            vueObj.errores = objData.errores;
                        }else{
                            vueObj.errores =[];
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
            formData.append("sector",this.strSector);
            formData.append("programa",this.strPrograma);

            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/SolicitudProyecto/getBuscar",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.arrProgramas = objData.programas;
            this.getBotones();
        },

        getData:async function(){
            const response = await fetch(base_url+"/Planeacion/Procesos/SolicitudProyecto/getDatosIniciales");
            const objData = await response.json();
            this.arrAreas = objData.areas;
            this.arrSectores = objData.sectores;
        },

        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            this.isLoading = true;
            const response = await fetch(base_url+"/Planeacion/Procesos/SolicitudProyecto/getDatos",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if(objData.status){
                const data = objData.data;
                this.arrConsecutivos =  objData.consecutivos;
                this.arrDetalle = data.detalle;
                this.arrAreas = objData.areas;
                this.intConsecutivo = data.id;
                this.intSolicita = data.solicita;
                this.strFecha = data.fecha_solicitud;
                this.strFechaVencimiento = data.fecha_vencimiento;
                this.strObjeto = data.objeto;
                this.strEstado = data.estado;
                this.objSector = {codigo:data.codigo_sector,nombre:data.nombre_sector,pdt_id:data.pdt_id};
                this.objPrograma = {codigo:data.codigo_programa,nombre:data.nombre_programa};
            }else{
                window.location.href=base_url+'/planeacion/procesos/solicitud-proyecto/ver/'+objData.consecutivo;
            }
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        selectItem:function ({...data},type=""){
            if(type =="banco_proyectos"){
                this.objProyecto = data;
                this.isModalBancoProyectos = false;
            }
        },

        addItem:function(type="producto",data={}){
            console.log(this.objProyecto);
            if(type=="banco_proyectos"){
                const vue = this;
                if(this.objProyecto.bpin == ""){
                    Swal.fire("Atención!","Debe seleccionar un proyecto bpin","warning");
                    return false;
                }
    
                let validarDetalle = this.arrDetalle.filter(function(e){
                    return e.sector == vue.objProyecto.sector && e.programa == vue.objProyecto.programa && e.dependencia == vue.objProyecto.dependencia
                    && e.bpin == vue.objProyecto.bpin && e.vigencia == vue.objProyecto.vigencia;
                });
    
                if(validarDetalle.length > 0){
                    Swal.fire("Atención!","Este proyecto ya fue agregado, intente con otro.","warning");
                    return false;
                }
    
                let obj = this.objProyecto
                this.arrDetalle.push(JSON.parse(JSON.stringify(obj)));
            }
        },

        delItem:function(type="producto",data){
            if(type=="producto"){
                let index = this.arrDetalle.findIndex(function(e){
                    return e.codigo_sector == data.codigo_sector && e.codigo_programa == data.codigo_programa && e.codigo_producto == data.codigo_producto;
                });
                this.arrDetalle.splice(index,1);
            }else{
                let index = this.arrDetalle.findIndex(function(e){return e.codigo == data.indicador;});
                let producto = this.arrDetalle[index];
                let actividades = producto.actividades;
                let indexActividad = actividades.findIndex(function(e){return e.descripcion == data.descripcion;});
    
                actividades.splice(indexActividad,1);
                this.arrDetalle[index].actividades = actividades;
            }
        },

        view:function(id){
            window.location.href=base_url+'/planeacion/procesos/solicitud-proyecto/ver/'+id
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
                    const response = await fetch(base_url+"/Planeacion/Procesos/SolicitudProyecto/changeEstado",{method:"POST",body:formData});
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
            window.location.href=base_url+'/planeacion/procesos/solicitud-proyecto/ver/'+id;
        },

        formatMoney:function(valor){
            valor = new String(valor);
            // Separar la parte entera y decimal
            const [integerPart, decimalPart] = valor.split(",");

            // Formatear la parte entera
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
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
    computed:{
        fechaVencimiento:function() {
            const fecha = new Date(this.strFecha);
            const diasVencimiento = 120;
            fecha.setDate(fecha.getDate() + diasVencimiento);
            const format = fecha.toISOString().split("T")[0];
            this.strFechaVencimiento = format;
            return format;
        },
        totalValor:function(){
            let total = 0;
            this.arrDetalle.forEach(e => {
                total+=parseFloat(e.valor);
            });
            return total;
        },
    }
};
Vue.createApp(app).mount("#myapp");
