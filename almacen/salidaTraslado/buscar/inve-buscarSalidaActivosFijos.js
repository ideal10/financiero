const URL = 'almacen/salidaTraslado/buscar/inve-buscarSalidaActivosFijos.php';
const URLPDF = '';
const URLEXCEL = '';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            isLoading:false,
            txtSearch: '',
            dateFechaIni: '',
            dateFechaFin: '',
            fechaBloqueo: '',
            arrItems: [],
        }
    },
    mounted() {
        this.searchData();
    },
    methods: {
        searchData: async function(intPagina=1){
            if ((this.dateFechaIni && !this.dateFechaFin) || (!this.dateFechaIni && this.dateFechaFin)) {
                Swal.fire("Error", "Si una fecha está llena, la otra también debe estarlo", "error");
                return false;
            }

            if (this.dateFechaIni > this.dateFechaFin) {
                Swal.fire("Error", "La fecha inicial no puede ser mayor que la fecha final", "error");
                return false;
            }

            this.paginaActual = intPagina;
            const formData = new FormData();
            formData.append("action","searchData");
            formData.append("txt_search",this.txtSearch);
            formData.append("fecha_ini",this.dateFechaIni);
            formData.append("fecha_fin",this.dateFechaFin);
            formData.append("limite_pagina", this.selectPorPagina);
            formData.append("pagina_actual", this.paginaActual);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.fechaBloqueo = objData.fecha_bloqueo;
            this.arrItems = objData.data;
            this.intInicioPagina  = objData.start_page;
            this.intTotalBotones = objData.limit_page;
            this.intTotalPaginas = objData.total_pages;
            this.getBotones();
            this.isLoading = false;
        },

        async changeStatus(item, type) {
            if (type == 1) {
                const result = await mostrarConfirmacion("anular", "anular");
                
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append("action","anulaEntrada");
                    formData.append("codigo",item.codigo);
                    const response = await fetch(URL,{method:"POST",body:formData});
                    const objData = await response.json();

                    if (objData.status) {
                        this.searchData();
                    } else {
                        Swal.fire(objData.msg, "", "error");
                    }
                }
            }
            
        },
        
        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);      
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },
    },
    computed:{

    }
})
