var app = new Vue({
    el:"#myapp",
    data() {
        const vigenciaActual = new Date().getFullYear();
        return {
            /* General */
            isLoading:false,
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            /* Crear */
            fechaRev: '',
            numeroFactura: '',
            codigoUsuario: '',
            estrato: '',
            lecturaAnterior: '0',
            lecturaActual: '0',
            consumo: '0',
            novedad: '0',
            motivo: '',
            arrItems: '',
            isModalNovedades: false,
            arrNovedades: [], arrNovedadesCopy: [],
            txtSearchNovedad: '',
            /* Vista */
            intConsecutivo: 0,
            arrConsecutivos: [],
            /* Buscar */
            arrData: [], arrDataCopy: [],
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
    /* --------------------------
        MÉTODOS PARA CREAR
    --------------------------- */
        async getInitialData() {  
            this.isLoading = true;
            const response = await fetch(base_url+"/ServiciosPublicos/Herramientas/ReversaFactura/getInitialData",{method:"POST"});
            const objData = await response.json();
            this.arrNovedades = this.arrNovedadesCopy = objData.novedades;
            this.isLoading = false;
        },  

        async validaFecha() {
            if (this.fechaRev == "") {
                return false;
            }
            const formData = new FormData();
            formData.append("fecha_reversion", this.fechaRev);
            const response = await fetch(base_url+"/ServiciosPublicos/Herramientas/ReversaFactura/validaFecha",{method:"POST",body:formData});
            const objData = await response.json();
            if (!objData.status) {
                this.fechaRev = "";
                Swal.fire(objData.msg, "", "warning");
            }
        },

        async getFactura() {
            if (this.numeroFactura == "") {
                return false;
            }
            const formData = new FormData();
            formData.append("numero_factura", this.numeroFactura);
            const response = await fetch(base_url+"/ServiciosPublicos/Herramientas/ReversaFactura/factura",{method:"POST",body:formData});
            const objData = await response.json();
            if (objData.status) {
                this.codigoUsuario = objData.data.cod_usuario;
                this.estrato = objData.data.descripcion;
                this.lecturaAnterior = objData.data.lectura_anterior;
                this.lecturaActual = objData.data.lectura_actual;
                this.consumo = objData.data.consumo_actual;
                this.novedad = objData.data.codigo_novedad;
                this.arrItems = objData.conceptos;
            } else {
                this.numeroFactura = "";
                Swal.fire(objData.msg, "", "warning");
            }
        },

        arrayFilter(type) {
            if (type == 'novedad') {
                this.arrNovedades = filterArray(this.arrNovedadesCopy, this.txtSearchNovedad, ['codigo_observacion', 'descripcion']);
            }
        },

        selectItem(type, item) {
            if (type == 'novedad') {
                this.novedad = item.codigo_observacion;
                this.arrNovedades = this.arrNovedadesCopy;
                this.txtSearchNovedad = "";
                this.isModalNovedades = false;
            }
        },

        /* --------------------------
            MÉTODOS GENERALES
        --------------------------- */
        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

        formatInputNumber(conFormato, sinFormato) {
            this[conFormato] = formatNumber(this[conFormato]);
            this[sinFormato] = this[conFormato].replace(/[^0-9.]/g, "");
        },
    },
})