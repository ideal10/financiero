var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            //Modales
            isModalTercero:false,
            isModalPlaca:false,
            isModalIngreso:false,
            isModalRev:false,
            //Paginación
            intPagina:1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            intTotalResultados:0,

            intConsecutivo:0,
            intTotal:0,
            intVigencia:new Date().getFullYear(),
            intPorcentaje:"",
            intIngresoInterno:"",
            strFile:"",
            strBuscar:"",
            strEstado:"",
            strConcepto:"",
            strRuta:"",
            strCodigo:"",
            strTercero:"",
            strPlaca:"",
            strConceptoRev:"",
            strFecha:new Date().toISOString().split("T")[0],
            strFechaRev:new Date().toISOString().split("T")[0],
            strFechaInicial: new Date(new Date().getFullYear(), 0, 1).toISOString().split("T")[0],
            strFechaFinal: new Date().toISOString().split("T")[0],
            selectPorPagina:25,
            selectMovimiento:"101",
            selectMedioPago:"CSF",
            selectTramite:"",
            selectCausacion:1,
            selectIngreso:"",
            selectEstado:"",
            arrEstados:[],
            arrData:[],
            arrIngresoDet:[],
            arrIngresos:[],
            arrBotones:[],
            arrConsecutivos:[],
            objTercero:{nombre:"",cedulanit:""},
            objRev:{nombre:"",id_recaudo:"",valor:""},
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
                fecha:"",
            },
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
            const response = await fetch(base_url+"/ModuloPlantilla/getInitialData");
            const objData = await response.json();
            this.arrIngresos = objData.ingresos;
        },
        save: async function(){
            if(this.selectMovimiento == "101"){
                if(this.selectIngreso == ""){
                    Swal.fire("Atencion!","Debe seleccionar el tipo de trámite.","warning");
                    return false;
                }
                if(this.selectMedioPago == ""){
                    Swal.fire("Atencion!","Debe escoger el medio de pago.","warning");
                    return false;
                }
                if(this.objAuto.placa == ""){
                    Swal.fire("Atención!","Debe seleccionar la placa","warning");
                    return false;
                }
                if(this.selectIngreso == 5 || this.selectIngreso == 4){
                    if(this.objTercero.cedulanit == ""){
                        Swal.fire("Atención!","Debe seleccionar el nuevo propietario","warning");
                        return false;
                    }
                }
            }else{
                if(this.objRev.id_recaudo ==""){
                    Swal.fire("Atención!","Debe elegir el ingreso a reversar","warning");
                    return false;
                }
                if(this.strConceptoRev ==""){
                    Swal.fire("Atención!","La descripción no puede estar vacio","warning");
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
                    let strNombreIngreso = app.arrIngresos.filter(function(e){return e.codigo==app.selectIngreso});
                    strNombreIngreso = strNombreIngreso.length > 0 ? strNombreIngreso[0].nombre : "";
                    const formData = new FormData();
                    formData.append("data",JSON.stringify(app.arrIngresoDet));
                    formData.append("fecha",app.strFecha);
                    formData.append("total",app.intTotal);
                    formData.append("causacion",app.selectCausacion);
                    formData.append("tercero",app.objTercero.cedulanit);
                    formData.append("auto",JSON.stringify(app.objAuto));
                    formData.append("ingreso",app.selectIngreso);
                    formData.append("nombre_ingreso",strNombreIngreso)
                    formData.append("id_rev",app.objRev.id_recaudo);
                    formData.append("mov",app.selectMovimiento);
                    formData.append("concepto_rev",app.strConceptoRev);
                    formData.append("fecha_rev",app.strFechaRev);
                    formData.append("mediopago", app.selectMedioPago)
                    app.isLoading = true;
                    const response = await fetch(base_url+"/ModuloPlantilla/save",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;
                    if(objData.status){
                        Swal.fire("Guardado",objData.msg,"success");
                        if(objData.id && app.intConsecutivo == 0){
                            setTimeout(function(){
                                window.location.href=base_url+'/ModuloPlantilla/ver/1';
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
        getEdit:async function(){
            const codigo = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("codigo",codigo);
            const response = await fetch(base_url+"/ModuloPlantilla/getEdit",{method:"POST",body:formData});
            const objData = await response.json();
            if(objData.status){
                const recibo = objData.data.recibo;
                if(recibo.estado == "R"){
                    const reversado = objData.data.reversado;
                    this.strFechaRev = reversado.fecha;
                    this.strConceptoRev = reversado.concepto;
                    this.objRev.codigo = reversado.id_recaudo;
                }
                this.arrConsecutivos = Array.from(new Set(objData.consecutivos.map(e=>{return JSON.stringify(e)}))).map(e=>{return JSON.parse(e)});
                this.intIngresoInterno = recibo.id_recibos;
                this.intConsecutivo = recibo.id_recaudo;
                this.objAuto.placa = recibo.placa;
                this.objTercero = {cedulanit:recibo.tercero,nombre:recibo.nombre_tercero};
                this.strFecha = recibo.fecha;
                this.strEstado = recibo.estado;
                this.strConcepto = recibo.concepto;
                this.selectMedioPago = recibo.medio_pago == 1 ? 'CSF' : 'SSF';

                const arrDet = recibo.det;
                arrDet.forEach(e => {
                    this.arrIngresoDet.push({
                        ingreso:{codigo:e.codigo_ingreso,nombre:e.nombre},
                        fuente:{codigo:e.codigo_fuente,nombre:e.nombre_fuente},
                        centro:{codigo:e.codigo_cc,nombre:e.nombre_centro},
                        valor:e.valor
                    });
                });
                this.arrIngresos = objData.ingresos;
                this.selectIngreso = recibo.tramite_id;
                let arrNombreIngreso = this.arrIngresos.filter(function(e){return e.codigo == app.selectIngreso});
                recibo.nombre_ingreso = arrNombreIngreso.length > 0 ? arrNombreIngreso[0].nombre :"";
                this.arrExportData = recibo;
                this.getTotal();

            }else{
                window.location.href=base_url+"/ModuloPlantilla/ver/"+objData.consecutivo;
            }
        },
        getSearch:async function (intPagina=1,tipoBusqueda="buscar",inputBusqueda = ""){
            let strBuscar = inputBusqueda != "" ? inputBusqueda : this.strBuscar;
            this.intPagina = intPagina;
            const formData = new FormData();
            formData.append("paginas",this.selectPorPagina);
            formData.append("pagina",this.intPagina);
            formData.append("fecha_inicial",this.strFechaInicial);
            formData.append("fecha_final",this.strFechaFinal);
            formData.append("codigo",this.strCodigo);
            formData.append("tipo",tipoBusqueda);
            formData.append("tercero",this.strTercero);
            formData.append("placa",this.strPlaca);
            formData.append("estado",this.selectEstado);
            formData.append("buscar",strBuscar);
            this.isLoading = true;
            const response = await fetch(base_url+"/ModuloPlantilla/getSearch",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.arrData = objData.data;
            this.arrExportData = objData.full_data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_records;
            this.arrEstados = objData.estados;
            if(tipoBusqueda == "terceros" && inputBusqueda != ""){
                this.objTercero = this.arrData.length > 0 ? this.arrData[0] : {nombre:"",cedulanit:""};
            }else if(tipoBusqueda == "placas" && inputBusqueda != ""){
                this.objAuto = this.arrData.length > 0 ? this.arrData[0] :  {placa:"",propietario:""};
            }else if(tipoBusqueda == "liquidacion" && inputBusqueda != ""){
                this.objRev = this.arrData.length > 0 ? this.arrData[0] :  {nombre:"",id_recaudo:"",valor:""};
            }
            this.getBotones();
        },
        getIngresoDet: async function(){
            this.arrIngresoDet = [];
            if(this.selectIngreso != ""){
                const formData = new FormData();
                formData.append("codigo",this.selectIngreso);
                const response = await fetch(base_url+"/ModuloPlantilla/getIngresoDet",{method:"POST",body:formData});
                const objData = await response.json();
                if(objData.status){
                    this.arrIngresoDet = Object.entries(objData.data)
                    .filter(([key]) => !isNaN(key))
                    .map(([_, { id_det, nombre, precio, concepto }]) => ({
                        numeral: id_det,
                        nombre,
                        valor: precio,
                        concepto
                    }));
                }else{
                    this.arrIngresoDet = [];
                }
            }
            this.getTotal();
        },
        getTotal:function(){
            this.intTotal = 0;
            this.arrIngresoDet.forEach(e => {
                this.intTotal+=parseFloat(e.valor);
            });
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
            window.location.href=base_url+"/ModuloPlantilla/ver/"+id;
        },
        anular:function(item){
            Swal.fire({
                title:"¿Estás segur@ de anular?",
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
                    formData.append("id",item.id_recaudo);
                    const response = await fetch(base_url+"/ModuloPlantilla/changeData",{method:"POST",body:formData});
                    const objData = await response.json();
                    if(objData.status){
                        app.getSearch(app.intPagina,"buscar");
                        Swal.fire("",objData.msg,"success");
                    }else{
                        Swal.fire("Error",objData.msg,"error");
                    }
                }else{
                    app.getSearch(app.intPagina,"buscar");
                }
            });

        },
        selectItem:function ({...data},type=""){
            if(type=="tercero"){
                this.objTercero = data;
                this.isModalTercero = false;
            }else if(type=="placas"){
                this.objAuto = data;
                this.isModalPlaca = false;
            }else if(type =="liquidacion"){
                this.objRev = data;
                this.isModalRev = false;
            }
        },
        exportData:function(type){
            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="pdf"){
                urlExport = base_url+"/ModuloPlantillaExport/exportPdf"
            }else if(type=="excel"){
                urlExport = base_url+"/ModuloPlantillaExport/exportExcel"
            }else if(type=="buscar"){
                urlExport = base_url+"/ModuloPlantillaExport/exportBuscarPdf"
            }
            form.action=urlExport;

            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("data",JSON.stringify(this.arrExportData));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
})
