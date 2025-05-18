var app = new Vue({
    el:"#myapp",
    data() {
        const hoy = new Date();
        const diaActual = hoy.getFullYear() + '-' +
        String(hoy.getMonth() + 1).padStart(2, '0') + '-' +
        String(hoy.getDate()).padStart(2, '0');

        return {
            /* General */
            isLoading:false,
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            intTotalResultados: 0,
            /* Crear */
            fechaCierre: '',
            fecha: diaActual,
            observaciones: '',
            billetes: '0', billetesFormt: '0',
            monedas: '0', monedasFormt: '0',
            consignaciones: '0', consignacionesFormt: '0',
            totalConteo: '0',
            totalCaja: '0',
            totalBanco: '0',
            totalRecaudo: '0',
            arrRecaudos: [],
            /* Vista */
            intConsecutivo: 0,
            arrConsecutivos: [],
            /* Buscar */
            arrData: [],
            txtFechaIni: '',
            txtFechaFin: '',
            intCodigo: '',
        }
    },
    mounted() {
        const intPageVal = this.$refs.pageType.value;
        if(intPageVal == 2){
            this.getView();
        }else if(intPageVal == 3){
            this.getSearch();
        }else{
            this.getInitialData();
        }
    },
    methods: {
        /* Crear */
        async getInitialData() {  
            // this.isLoading = true;
            // const response = await fetch(base_url+"/ServCierreDiario/getInitialData",{method:"POST"});
            // const objData = await response.json();
            // this.isLoading = false;
        },  

        sumaConteo() {
            let valueBilletes = parseFloat(this.billetes) || 0;
            let valueMonedas = parseFloat(this.monedas) || 0;
            let valueConsignaciones = parseFloat(this.consignaciones) || 0;
            let total = valueBilletes + valueMonedas + valueConsignaciones;
            this.totalConteo = total;
        },

        async getRecaudos() {
            let formData = new FormData();
            formData.append("fecha",this.fechaCierre);
            const response = await fetch(base_url+"/ServCierreDiario/getRecaudos",{method:"POST",body:formData});
            const objData = await response.json();      
            this.arrRecaudos = objData.arr_recaudos;    
            this.totalCaja = objData.total_caja;
            this.totalBanco = objData.total_banco;
            this.totalRecaudo = objData.total.toString();
            this.consignaciones = objData.total_banco;
            this.consignacionesFormt = this.formatNumber(objData.total_banco.toString());
            this.sumaConteo();
        },
        
        async save() {
            if (this.fecha == "" || this.observaciones == "") {
                Swal.fire("Atención!","Los campos de fecha y observaciones son obligatorios","warning");
                return false;
            }

            if (this.arrRecaudos.length == 0) {
                Swal.fire("Atención!","No puedes hacer cierre de un día que no has registrado recaudos!","warning");
                return false;
            }

            if (this.totalRecaudo == "" || this.totalRecaudo == "0") {
                Swal.fire("Atención!","El total de recaudo no puede ser cero!","warning");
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
            }).then(async function(result) {
                if(result.isConfirmed) {
                    const formData = new FormData();
                    formData.append("fecha_cierre", app.fechaCierre);
                    formData.append("fecha", app.fecha);
                    formData.append("observaciones", app.observaciones);
                    formData.append("conteo_billetes", app.billetes);
                    formData.append("conteo_monedas", app.monedas);
                    formData.append("conteo_consignaciones", app.consignaciones);
                    formData.append("total_conteo", app.totalConteo);
                    formData.append("total_caja", app.totalCaja);
                    formData.append("total_banco", app.totalBanco);
                    formData.append("total_recaudos", app.totalRecaudo);

                    app.isLoading = true;
                    const response = await fetch(base_url+"/ServCierreDiario/save",{method:"POST",body:formData});
                    const objData = await response.json();
                    app.isLoading = false;

                    if (objData.status) {
                        Swal.fire(objData.msg,"","success");
                        if(objData.id){
                            setTimeout(function(){
                                window.location.href=base_url+'/ServCierreDiario/ver/'+objData.id;
                            },1500);
                        }
                    }
                    else {
                        Swal.fire(objData.msg,"","warning");
                    }
                }
            });
        },

        /* Vista */
        async getView() {
            const id = this.$refs.intConsecutivo.value;
            let formData = new FormData();
            formData.append("id",id);
            this.isLoading = true;
            const response = await fetch(base_url+"/ServCierreDiario/getView",{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            if (objData.status) {
                this.fechaCierre = objData.data.fecha_cierre;
                this.fecha = objData.data.fecha;
                this.observaciones = objData.data.observaciones;
                this.billetes = objData.data.conteo_billetes;
                this.monedas = objData.data.conteo_monedas;
                this.consignaciones = objData.data.conteo_consignaciones;
                this.totalConteo = objData.data.total_conteo;
                this.totalCaja = objData.data.total_caja;
                this.totalBanco = objData.data.total_banco;
                this.totalRecaudo = objData.data.total_recaudos;
                this.intConsecutivo = objData.data.id;
                this.arrConsecutivos = objData.consecutivos;
                this.arrRecaudos = objData.arr_recaudos;
            } else {
                Swal.fire(objData.msg,"","warning");
            }  
        },

        /* Buscar */
        async getSearch(intPagina=1) {
            this.paginaActual = intPagina;
            let formData = new FormData();
            formData.append("codigo", this.intCodigo);
            formData.append("fecha_ini", this.txtFechaIni);
            formData.append("fecha_fin", this.txtFechaFin);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            this.isLoading = true;
            const response = await fetch(base_url+"/ServCierreDiario/getSearch",{method:"POST",body:formData});
            const objData = await response.json();
            this.arrData = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.intTotalResultados = objData.total_row;
            this.getBotones();
            this.isLoading = false;
        },
        //formatos
        nextItem:function(type){
            let id = this.intConsecutivo;
            let index = this.arrConsecutivos.findIndex(function(e){return e.id == id});
            if(type=="next" && app.arrConsecutivos[++index]){
                id = this.arrConsecutivos[index++].id;
            }else if(type=="prev" && app.arrConsecutivos[--index]){
                id = this.arrConsecutivos[index--].id;
            }
            window.location.href=base_url+"/ServCierreDiario/ver/"+id;
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        async arrayFilter() {
            search = this.txtSearch.toLowerCase();
            this.arrData = [...this.arrDataCopy.filter(e=>e.nombre.toLowerCase().includes(search) || e.id.toLowerCase().includes(search))];
        },

        /* Formatos para mostrar información */
        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = this.formatNumber(this[conFormato]);
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
        },

        formatNumber(number) {
            if (!number) return ""; // Si no hay entrada, retorna vacío
    
            // Elimina caracteres no válidos (excepto números y el punto decimal)
            number = number.replace(/[^0-9.]/g, "");
    
            // Divide la parte entera y decimal
            const [integerPart, decimalPart] = number.split(".");
    
            // Formatear la parte entera con separador de miles
            const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    
            // Si hay parte decimal, la une; si no, devuelve solo la parte entera
            return decimalPart !== undefined
                ? `${formattedInteger}.${decimalPart.slice(0, 2)}` // Limita a 2 decimales si es necesario
                : formattedInteger;
        },

        formatFecha: function(fecha) {
            // Separar la fecha en componentes
            const parts = fecha.split('-');
            if (parts.length !== 3) {
                throw new Error('Formato de fecha inválido. Use Y-m-d.');
            }
            const year = parts[0];
            const month = parts[1];
            const day = parts[2];

            // Retornar la fecha en el formato deseado
            return `${day}/${month}/${year}`;
        },

        viewFormatNumber: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);  
        },
    },
})
