const URL = "almacen/controllers/KardexInventarioController.php";
var app = new Vue({
    el:"#myapp",
    data() {
        return {
            /* general */
            isLoading: false,
            bodegas: [],
            selectBodega: '',
            txtFechaIni: '',
            txtFechaFin: '',
            txtCodArticulo: '',
            txtNameArticulo: '',
            kardex: [],

            /* Paginacion */
            arrBotones:[],
            paginaActual: 1,
            intInicioPagina:1,
            intTotalPaginas:1,
            intTotalBotones:1,
            selectPorPagina:25,
        }
    },
    mounted() {        
        this.intPageVal = this.$refs.pageType.value;
        if(this.intPageVal == 1){
            this.getDataCreate();
        }
    },
    methods: {
        async getDataCreate() {
            let formData = new FormData();
            formData.append("action", "getDataCreate");
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.bodegas = objData.bodegas;
            this.isLoading = false;
        },

        async SearchCodArticulo() {
            let formData = new FormData();
            formData.append("action", "searchArticulo");
            formData.append("cod_articulo", this.txtCodArticulo);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();

            if (objData.status) {
                this.txtNameArticulo = objData.nombre;
            } else {
                this.txtNameArticulo = "";
                Swal.fire("Error!",objData.msg,"warning");
            }
        },

        async getDataKardex() {
            if (this.selectBodega == "") {
                Swal.fire("Atención!","El campo de bodega es obligatorio","warning");
                return false;
            }

            if((this.txtFechaIni != "" && this.txtFechaFin == "") || (this.txtFechaIni == "" && this.txtFechaFin != "")) {
                Swal.fire("Atención!","Ambas fechas deben ser digitadas!","warning");
                return false;
            }

            let formData = new FormData();
            formData.append("action", "getDataKardex");
            formData.append("bodega_id", this.selectBodega);
            formData.append("fecha_ini", this.txtFechaIni);
            formData.append("fecha_fin", this.txtFechaFin);
            formData.append("cod_articulo", this.txtCodArticulo);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.kardex = objData.kardex;
            this.isLoading = false;
        },

        /* Formatos */
        formatFecha: function(fecha) {
            if (fecha == "N/A") {
                return "N/A";
            }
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

        pdf: function() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = URLPDF;       
            
            function addField(name,value){
                const input = document.createElement("input");
                input.type="hidden";
                input.name=name;
                input.value = value;
                form.appendChild(input);
            }

            addField("action", "pdf");
            addField("data_cab", JSON.stringify(this.arrViewCab));
            addField("data_det", JSON.stringify(this.arrViewDet));
            
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
    computed:{

    }
})
