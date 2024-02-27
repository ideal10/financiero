const URL ='almacen/EntradaCompra/crear/inve-gestionEntradaCompra.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading:false,
            isModalArticulos:false,
            isModalRegistro:false,
            strSearch:"",
            strBuscarCodArticulo:"",
            strMedida:"",
            strModelo:"",
            strMarca:"",
            strSerie:"",
            intValor:"",
            intCantidad:"",
            intResults:0,
            intPage:1,
            intTotalPages:1,
            intConsecutivo:0,
            intTotalValor:0,
            arrArticulos:[],
            arrCentros:[],
            arrBodegas:[],
            arrArticulos:[],
            arrProductos:[],
            arrRegistros:[],
            objArticulo:{"codigo":"","nombre":"","unidad":""},
            objRegistro:{"consvigencia":"","detalle":"","valor":""},
            selectMovimiento:1,
            selectEntrada:"01",
            selectCostos:"",
            selectBodegas:""
        }
    },
    mounted() {
        this.getData();
    },
    methods: {  
        getData: async function(){
            const formData = new FormData();
            formData.append("action","get");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.arrCentros = objData.centros;
            this.arrBodegas = objData.bodegas;
            this.arrArticulos = objData.articulos;
            this.intResults = objData.articulos_resultados;
            this.intTotalPages = objData.articulos_paginas;
            this.intConsecutivo = objData.consecutivo;
            this.arrRegistros = objData.registros;
        },
        search: async function(page=1,option=""){
            let search =""
            if(page <= 0){
                page = 1;
                this.intPage = page;
            }else if(page > this.intTotalPages){
                page = this.intTotalPages;
                this.intPage = page;
            }
            if(option=="cod_articulo") search = this.strBuscarCodArticulo;
            if(option=="articulo") search = this.strSearch;
            this.isLoading = true;
            const formData = new FormData();
            formData.append("action","search");
            formData.append("search",search);
            formData.append("option",option);
            formData.append("page",page);
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            if(option=="cod_articulo"){
                this.objArticulo = objData.data;
                this.strArticuloNombre = this.objArticulo.nombre;
            }else{
                this.arrArticulos = objData.data;
                this.intResults = objData.total;
                this.intTotalPages = objData.total_pages;
            }
            this.isLoading = false;
        },
        selectItem: async function(item,type){
            if(type=="articulo"){
                this.objArticulo = item;
                this.strBuscarCodArticulo = this.objArticulo.codigo_articulo;
                this.strArticuloNombre = this.objArticulo.nombre;
                this.strMedida = this.objArticulo.unidad;
            }else{
                this.objRegistro = item;
            }
        },
        addProducto: function(){
            if(this.objRegistro.consvigencia ==""){
                Swal.fire("Error","Por favor, seleccione un registro presupuestal.","error");
                return false;
            }

            if(this.selectCostos == "" || this.selectBodegas == "" ){
                Swal.fire("Error","El centro de costo y bodega deben ser seleccionados.","error");
                return false;
            }

            if(this.objArticulo.codigo == ""){
                Swal.fire("Error","Debe seleccionar un artículo.","error");
                return false;
            }
            if(this.intCantidad== "" || this.intValor== "" ){
                Swal.fire("Error","La cantidad y el valor del artículo son obligatorios.","error");
                return false;
            }
            
            let objProduct = {
                "codigo":this.objArticulo.codigo_articulo,
                "nombre":this.objArticulo.nombre,
                "unidad":this.objArticulo.unidad,
                "cantidad":this.intCantidad,
                "valor":this.intValor,
                "total":this.intValor*this.intCantidad,
                "modelo":this.strModelo,
                "marca":this.strMarca,
                "serie":this.strSerie,
                "bodega":this.selectBodegas,
                "centro":this.selectCostos
            }

            let total = 0;
            if(this.arrProductos.length > 0){
                this.arrProductos.forEach(element => {
                    total +=element.total;
                });
                total = total+objProduct.total;
                console.log(total);
                if(total > this.objRegistro.valor){
                    Swal.fire("Error","La suma del valor total de los artículos no debe superar el valor presupuestal.","error");
                    return false;
                }
                let index = this.arrProductos.map(el=>el.codigo).indexOf(objProduct.codigo);
                if(index > -1 && this.arrProductos[index]['codigo_articulo'] == objProduct.codigo){
                    Swal.fire("Error","Este artículo ya se agregó, intente con otro.","error");
                    return false;
                }
                this.intTotalValor = total;
                this.arrProductos.push(objProduct);
            }else{
                if(objProduct['total'] > this.objRegistro.valor){
                    Swal.fire("Error","El valor total no debe superar el valor presupuestal","error");
                    return false;
                }
                this.arrProductos.push(objProduct);
            }
            this.strBuscarCodArticulo = "";
            this.objArticulo.nombre = "";
            this.strMedida = "";
            this.intCantidad = "";
            this.intValor = "";
            this.strModelo = "";
            this.strSerie = "";
            this.strMarca = "";
        },
        delProducto: function(item){
            let index = this.arrProductos.map(el=>el.codigo_articulo).indexOf(item.codigo_articulo);
            this.arrProductos.splice(index,1);
        },
        save:async function(){
            if(this.objRegistro.consvigencia ==""){
                Swal.fire("Error","Por favor, seleccione un registro presupuestal.","error");
                return false;
            }
            if(this.arrProductos.length <= 0){
                Swal.fire("Error","Debe agregar al menos un artículo.","error");
                return false;
            }
        },
        formatNumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },
    },
})