var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            intPageVal: "",
            txtConsecutivo:0,
            txtNombre:"",
            arrSearch:[],
            arrSearchCopy:[],
            strBuscar:"",
            strResultados:0,
            arrConsecutivos:[],
            selectEstado:"",
            arrEstados:[],
            intTotalResultados:0,
            txtEstado:"",
            opcion:0,
            arrTipos:[],
            arrClases:[],
            arrClasesCopy:[],
            arrMarcas:[],
            arrMarcasCopy:[],
            arrLineas:[],
            arrLineasCopy:[],
            arrBotones:[],
            arrData:[],
            selectMarca:"",
            selectTipo:"",
            selectClase:"",
            selectLinea:"",
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            arrOpciones:{
                1:base_url+"/TransCaracterizacionVehiculos/editarServicio",
                2:base_url+"/TransCaracterizacionVehiculos/editarClase",
                3:base_url+"/TransCaracterizacionVehiculos/editarCombustible",
                4:base_url+"/TransCaracterizacionVehiculos/editarCilindraje",
                5:base_url+"/TransCaracterizacionVehiculos/editarPublico",
                6:base_url+"/TransCaracterizacionVehiculos/editarOcupantes",
                7:base_url+"/TransCaracterizacionVehiculos/editarCapacidad",
                8:base_url+"/TransCaracterizacionVehiculos/editarPotencia",
                9:base_url+"/TransCaracterizacionVehiculos/editarMarca",
                10:base_url+"/TransCaracterizacionVehiculos/editarColor",
                11:base_url+"/TransCaracterizacionVehiculos/editarLinea",
                12:base_url+"/TransCaracterizacionVehiculos/editarCarroceria",
            }
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        this.opcion = this.$refs.option.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }
        if(this.opcion == 11 || this.opcion == 9){
            this.getData();
        }
    },
    methods: {
        getData:async function(){
            let formData = new FormData();
            formData.append("action","get");
            formData.append("opcion",this.opcion);
            const response = await fetch(base_url+"/TransCaracterizacionVehiculos/getData",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrTipos = objData.tipos;
            this.arrClases = objData.clases;
            this.arrMarcas = objData.marcas;
            this.arrLineas = objData.lineas;
        },
        getEdit:async function(){
            if(this.opcion == 11 || this.opcion == 9){
                await this.getData();
            }
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("action","edit");
            formData.append("codigo",codigo);
            formData.append("opcion",this.opcion);
            const response = await fetch(base_url+"/TransCaracterizacionVehiculos/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                this.txtConsecutivo = objData.data.id;
                this.txtNombre = objData.data.nombre;
                this.arrConsecutivos = objData.consecutivos;
                this.txtEstado = objData.data.estado;
                this.selectTipo = objData.data.tipo_id;
                this.changeFiltro('tipo');
                this.selectClase = objData.data.clase_id;
                this.changeFiltro('clase');
                this.selectMarca = this.opcion == 11 ? objData.data.marca_id : "";
            }else{
                window.location.href=app.arrOpciones[app.opcion]+'?id='+objData.consecutivo;
            }
        },
        changeFiltro:function(tipo="marca"){
            if(tipo=="marca"){
                this.selectLinea ="";
                this.arrLineasCopy = [...this.arrLineas.filter(function(e){return e.marca_id == app.selectMarca})];
            }else if(tipo=="clase"){
                this.selectMarca ="";
                this.selectLinea ="";
                this.arrLineasCopy = [];
                this.arrMarcasCopy = [...this.arrMarcas.filter(function(e){return e.clase_id == app.selectClase})];
            }else if(tipo=="tipo"){
                this.selectClase ="";
                this.selectMarca ="";
                this.selectLinea ="";
                this.arrLineasCopy = [];
                this.arrMarcasCopy = [];
                this.arrClasesCopy = [...this.arrClases.filter(function(e){return e.tipo_id == app.selectTipo})];
            }
        },
        getSearch:async function(intPagina=1){
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("buscar",this.strBuscar);
            formData.append("opcion",this.opcion);
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo",this.selectTipo);
            formData.append("clase",this.selectClase);
            formData.append("marca",this.selectMarca);
            formData.append("linea",this.selectLinea);
            const response = await fetch(base_url+"/TransCaracterizacionVehiculos/getSearch",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;
            this.getBotones();
        },
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },
        save:async function(){
            if(this.txtNombre==""){
                Swal.fire("Atención!","El campo no puede estar vacio.","warning");
                return false;
            }
            if(this.opcion == 11){
                if(this.selectMarca=="" || this.selectTipo=="" || this.selectClase==""){
                    Swal.fire("Atención!","Debe seleccionar el tipo, clase y marca.","warning");
                    return false;
                }
            }
            if(this.opcion == 9){
                if(this.selectTipo=="" || this.selectClase==""){
                    Swal.fire("Atención!","Debe seleccionar el tipo y clase.","warning");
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
                    formData.append("nombre",app.txtNombre);
                    formData.append("opcion",app.opcion);
                    formData.append("tipo",app.selectTipo);
                    formData.append("clase",app.selectClase);
                    formData.append("marca",app.selectMarca);
                    formData.append("consecutivo",app.txtConsecutivo);
                    app.isLoading = true;
                    const response = await fetch(base_url+"/TransCaracterizacionVehiculos/save",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && app.txtConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=app.arrOpciones[app.opcion]+'/'+objData.id;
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
                    formData.append("estado",item.estado.caracter =='S' ? 'N' : 'S');
                    formData.append("opcion",app.opcion);
                    const response = await fetch(base_url+"/TransCaracterizacionVehiculos/changeData",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        app.getSearch(app.intPagina);
                        Swal.fire("Estado actualizado","","success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    app.getSearch(app.intPagina);
                }
            });

        },
        nextItem:function(type){
            let id = this.txtConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
           window.location.href=app.arrOpciones[app.opcion]+'/'+id;
        },
    },
})
