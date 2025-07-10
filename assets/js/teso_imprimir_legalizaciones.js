var app = new Vue({
    el:"#myapp",
    data() {
        return {
            /* General */
            isLoading:false,
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
            /* Buscar */
            intConsecIni: '',
            intConsecFin: '',
            txtFechaIni: '',
            txtFechaFin: '',
            txtSearch: '',
            arrSearch: [],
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
        async getData() {  
            if ((this.intConsecIni === "" || this.intConsecFin === "") && (this.txtFechaIni === "" || this.txtFechaFin === "") && this.txtSearch === "") {
                Swal.fire("Atención", "Debes usar al menos uno de los siguientes conjuntos de filtros: Consecutivo Inicial y Consecutivo Final, Fecha Inicial y Fecha Final, o Buscar", "warning");
                return false;
            }

            if (this.intConsecIni != "" && this.intConsecFin != "") {
                if (parseInt(this.intConsecIni) > parseInt(this.intConsecFin)) {
                    Swal.fire("Atención", "El consecutivo inicial debe ser menor o igual al consecutivo final", "warning");
                    return false;
                }
            }

            if (this.txtFechaIni != "" && this.txtFechaFin != "") {
                if (this.txtFechaIni > this.txtFechaFin) {
                    Swal.fire("Atención", "La fecha inicial debe ser menor o igual a la fecha final", "warning");
                    return false;
                }
            }

            this.isLoading = true;
            const formData = new FormData();
            formData.append("consec_ini", this.intConsecIni);
            formData.append("consec_fin", this.intConsecFin);
            formData.append("fecha_ini", this.txtFechaIni);
            formData.append("fecha_fin", this.txtFechaFin);
            formData.append("search", this.txtSearch);
            const response = await fetch(base_url+"/TesoImprimirLegalizaciones/getLegalizaciones",{method:"POST", body:formData});
            const objData = await response.json();
            this.arrSearch = objData.data;
            this.isLoading = false;
        },  

        exportData(type) {
            if (this.arrSearch.length == 0) {
                return false;
            }

            let urlExport ="";
            const form = document.createElement("form");
            form.method ="post";
            form.target="_blank";
            if(type=="excel"){
                urlExport = base_url+"/TesoImprimirLegalizaciones/excelBuscar"
            }else if(type=="pdf"){
                urlExport = base_url+"/TesoImprimirLegalizaciones/pdfBuscar"
            }
            form.action=urlExport;
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }
            addField("data",JSON.stringify(this.arrSearch));
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        getBotones:function(){
            this.arrBotones = [];
            for (let i = this.intInicioPagina; i < this.intTotalBotones; i++) {
                this.arrBotones.push(i);
            }
        },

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
