const URL ='transporte/controllers/LiquidacionImpuestoController.php';
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModal:false,
            isCheckAll:true,
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intConsecutivo:0,
            intVigencia:new Date().getFullYear(),
            intPorcentaje:"",
            strBuscar:"",
            strEstado:"",
            strFecha:new Date().toISOString().split("T")[0],
            selectPorPagina:25,
            selectVigencia:"",
            arrVigencias:[],
            arrData:[],
            arrBotones:[],
            arrConsecutivos:[],
            objAuto:{
                id:"",
                placa:"",
                departamento:"",
                municipio:"",
                clase:"",
                marca:"",
                linea:"",
                modelo:"",
                combustible:"",
                cilindraje:"",
                carga:"",
                pasajeros:"",
                potencia:"",
                publico:"",
                carroceria:"",
                antiguo:"",
                blindaje:"",
                nombre:"",
                cc:"",
                telefono:"",
                departamento_tercero:"",
                municipio_tercero:"",
                direccion:"",
                celular:"",
            },
            objTotal : {
                "avaluo":0,
                "tarifa":0,
                "descuento":0,
                "sancion":0,
                "impuesto":0,
                "impuesto_descuento":0,
                "semaforizacion":0,
                "interes_mora":0,
                "dias_mora":0,
                "total":0
            }
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getEdit();
        }else if(intPageVal == 3){
            this.getSearch();
        }else{
            this.getData();
            this.getSearch(1,"placas");
        }
    },
    methods: {
        save: async function(){
            if(this.selectDescuento == "" || this.selectDescuento == ""){
                Swal.fire("Atención!","Todos los campos con (*) son obligatorios.","warning");
                return false;
            }
            if(this.selectDescuento < 0 || this.selectDescuento > 100){
                Swal.fire("Atención!","El porcentaje no puede ser menor a 0 o mayor a 100.","warning");
                return false;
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
                    formData.append("tipo",app.selectDescuento);
                    formData.append("fecha",app.strFecha);
                    formData.append("porcentaje",app.intPorcentaje);
                    formData.append("consecutivo",app.intConsecutivo);
                    app.isLoading = true;
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && app.txtConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href='trans-descuentos-editar?id='+objData.id;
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
        getData: async function(){
            let formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrVigencias = objData.vigencias;
            this.selectVigencia = this.arrVigencias[0].nombre;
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
                this.strEstado = objData.data.estado;
                this.strFecha =  objData.data.fecha;
                this.selectDescuento = objData.data.tipo;
                this.intPorcentaje = objData.data.porcentaje;
            }else{
                window.location.href='trans-descuentos-editar?id='+objData.consecutivo;
            }
        },
        getSearch:async function (intPagina=1,tipoBusqueda=""){
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("action","search");
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("tipo",tipoBusqueda);
            formData.append("buscar",this.strBuscar);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
        },
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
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
        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
           window.location.href='trans-descuentos-editar?id='+id;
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
                        app.getSearch();
                        Swal.fire("Estado actualizado","","success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    app.search();
                }
            });

        },
        getImpuesto: async function(){
            if(this.objAuto.placa !="" && this.selectVigencia != ""){
                const formData = new FormData();
                formData.append("action","impuesto");
                formData.append("vigencia",this.selectVigencia);
                formData.append("fecha",this.strFecha);
                formData.append("data",JSON.stringify(this.objAuto));
                const response = await fetch(URL,{method:"post",body:formData});
                const objData = await response.json();
                this.objTotal = objData;
            }
        },
        selectItem:function ({...data},type=""){
            if(type=="placas"){
                this.objAuto = data;
                this.getImpuesto();
                this.isModal = false;
            }
        }
    },
})
