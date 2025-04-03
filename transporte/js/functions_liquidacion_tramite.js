const URL ='transporte/controllers/LiquidacionTramiteController.php';
const URLEXPORT ='transporte/controllers/LiquidacionTramiteExportController.php';
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModalTercero:false,
            isModalPlaca:false,
            isModalIngreso:false,
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intConsecutivo:0,
            intVigencia:new Date().getFullYear(),
            intPorcentaje:"",
            strFile:"",
            strBuscar:"",
            strEstado:"",
            strConcepto:"",
            strRuta:"",
            strCodigo:"",
            strTercero:"",
            strFecha:new Date().toISOString().split("T")[0],
            strFechaInicial: new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal: new Date().toISOString().split("T")[0],
            selectPorPagina:25,
            selectMovimiento:"101",
            selectMedioPago:"CSF",
            selectTramite:"",
            selectCausacion:1,
            arrData:[],
            arrIngresos:[],
            arrBotones:[],
            arrConsecutivos:[],
            objTercero:{nombre:"",cedulanit:""},
            objPlaca:{placa:"",propietario:""},
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch(1,"buscar");
        }else{
            this.getInitialData();
        }
    },
    methods: {
        getInitialData: async function(){
            const formData = new FormData();
            formData.append("action","initial");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrIngresos = objData.ingresos;
        },
        save: async function(){
            let strFile = this.strFile;
            let file ="";
            let strExtension ="";
            if(this.strConcepto == "" || this.objTercero.cedulanit == "" || this.strFecha == ""){
                Swal.fire("Error","Todos los campos con (*) son obligatorios.","error");
                return false;
            }
            if(this.intConsecutivo == 0){
                if(strFile.length == 0 ){
                    Swal.fire("Error","Debe subir un archivo PDF.","error");
                    return false;
                }
            }
            if(strFile != ""){
                file = strFile[0];
                let arrNombre = file.name.split(".");
                strExtension = arrNombre[arrNombre.length-1];
                if(strExtension != "pdf" && strExtension != ""){
                    Swal.fire("Error","El tipo de archivo es incorrecto, debe ser PDF.","error");
                    return false;
                }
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
                    formData.append("concepto",app.strConcepto);
                    formData.append("fecha",app.strFecha);
                    formData.append("documento",app.objTercero.cedulanit);
                    formData.append("file",file);
                    formData.append("ruta",app.strRuta);
                    formData.append("consecutivo",app.intConsecutivo);
                    app.isLoading = true;
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && app.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href='teso-notificacion-embargo-editar?id='+objData.id;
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
        getFile:function(element){
            this.strFile = element.event.target.files;
        },
        getEdit:async function(){
            const codigo = new URLSearchParams(window.location.search).get('id');
            let formData = new FormData();
            formData.append("action","edit");
            formData.append("codigo",codigo);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                this.intConsecutivo = objData.data.id;
                this.arrConsecutivos = objData.consecutivos;
                this.strFecha = objData.data.fecha;
                this.strEstado = objData.data.estado;
                this.strRuta = objData.data.ruta;
                this.strConcepto = objData.data.concepto;
                this.objTercero = objData.data.tercero;
            }else{
                window.location.href='teso-notificacion-embargo-editar?id='+objData.consecutivo;
            }
        },
        getSearch:async function (intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("action","search");
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("codigo",this.strCodigo);
            formData.append("tipo",tipoBusqueda);
            formData.append("tercero",this.strTercero);
            formData.append("buscar",strBuscar);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            if(tipoBusqueda == "terceros" && inputBusqueda != ""){
                this.objTercero = this.arrData.length > 0 ? this.arrData[0] : {nombre:"",cedulanit:""};
            }else if(tipoBusqueda == "placas" && inputBusqueda != ""){
                this.objPlaca = this.arrData.length > 0 ? this.arrData[0] :  {placa:"",propietario:""};
            }
            this.getBotones();
        },
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },
        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
           window.location.href='teso-notificacion-embargo-editar?id='+id;
        },
        changeStatus:function(item){
            Swal.fire({
                title:"¿Estás segur@ de cambiar el estado?",
                text:"",
                icon: 'warning',
                showCancelButton:true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText:"Sí",
                cancelButtonText:"No, cancelar"
            }).then(async function(result){
                if(result.isConfirmed){
                    const formData = new FormData();
                    formData.append("action","change");
                    formData.append("id",item.id);
                    formData.append("estado",item.estado =='S' ? 'N' : 'S');
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        app.getSearch(1,"buscar");
                        Swal.fire("Estado actualizado","","success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    app.getSearch(1,"buscar");
                }
            });
        },
        selectItem:function ({...data},type=""){
            if(type=="tercero"){
                this.objTercero = data;
                this.isModalTercero = false;
            }else if(type=="placas"){
                this.objPlaca = data;
                this.isModalPlaca = false;
            }
        }
    },
})
