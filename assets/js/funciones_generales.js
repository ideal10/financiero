/**
    * Muestra un diálogo de confirmación con SweetAlert2.
    * @param {string} titulo - Título de la confirmación.
    * @param {string} accion - Acción a confirmar.
    * @returns {Promise} Promesa con el resultado de la confirmación.
*/
function mostrarConfirmacion(titulo, accion) {
    return Swal.fire({
        title: `¿Estás segur@ de ${titulo}?`,
        text: "",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",
        cancelButtonColor: "#d33",
        confirmButtonText: `Sí, ${accion}`,
        cancelButtonText: "No, cancelar"
    });
}

function mostrarConfirmacionGuardado(titulo, texto, esEdicion = false) {
    const accion = esEdicion ? 'actualizar' : 'guardar';
    const detalle = esEdicion ? 'Se modificarán los datos de' : 'Se creará un nuevo registro para';

    return Swal.fire({
        title: `¿Desea ${accion} este ${titulo}?`,
        text: `${detalle} ${texto}`,
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: "#3085d6", // Puedes cambiarlo por el azul de tu barra de navegación si deseas
        cancelButtonColor: "#d33",
        confirmButtonText: "Sí, guardar",
        cancelButtonText: "No, cancelar"
    });
}

/**
 * Muestra una alerta de éxito estilizada.
 * @param {string} titulo - El nombre del módulo o elemento (ej: 'Artículo')
 * @param {string} accion - La acción realizada (ej: 'guardado' o 'actualizado')
 */
function mostrarExitoGuardado(titulo, accion = 'guardado') {
    return Swal.fire({
        title: `¡${titulo} ${accion}!`,
        text: `El ${titulo} se ha ${accion} correctamente en el sistema.`,
        icon: "success",
        confirmButtonColor: "#3085d6", // Mantén el color azul corporativo
        confirmButtonText: "Aceptar"
    });
}

/**
 * Muestra una alerta de error genérica o detallada.
 * @param {string} mensaje personalizado o el objeto de error capturado
 */
function mostrarErrorGuardado(errorCustom = null) {
    // Si pasas un texto lo usa, si no, pone un mensaje genérico por defecto
    const mensaje = typeof errorCustom === 'string' 
        ? errorCustom 
        : "No se pudo procesar la solicitud. Por favor, verifique los datos o intente más tarde.";

    return Swal.fire({
        title: "Hubo un error",
        text: mensaje,
        icon: "error",
        confirmButtonColor: "#d33",
        confirmButtonText: "Cerrar"
    });
}

function modalLoading(title) {
    Swal.fire({
        title: title,
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: (modal) => {
            Swal.showLoading();
        }
    });
}

/**
    * Formatea un valor numérico a formato de moneda (USD).
    * @param {string|number} valor - Valor a formatear.
    * @returns {string} Valor formateado con símbolo $ y separadores de miles.
*/
function viewFormatNumber(valor) {
    if (valor == "") return "";
    return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);  
}

/**
    * Convierte una fecha en formato Y-m-d a d/m/Y.
    * @param {string} fecha - Fecha en formato Y-m-d.
    * @returns {string} Fecha en formato d/m/Y.
    * @throws {Error} Si el formato de entrada es inválido.
*/
function formatFecha(fecha) {
    if (fecha == "") return "";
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
}

/**
    * Formatea un número con separadores de miles y decimales (ej: "1234.56" → "1,234.56").
    * @param {string|number} number - Valor a formatear.
    * @returns {string} Número formateado o cadena vacía si no hay entrada.
*/
function formatNumber(number) {
    if (number === null || number === undefined || number === "") return "";
    number = number.toString().replace(/[^0-9.]/g, "");
    if (number === "") return "";
    const [integerPart, decimalPart] = number.split(".");
    const formattedInteger = integerPart.replace(/\B(?=(\d{3})+(?!\d))/g, ",");
    return decimalPart !== undefined
        ? `${formattedInteger}.${decimalPart.slice(0, 2)}`
        : formattedInteger;
}

/**
    * Filtra un array de objetos según un término de búsqueda en múltiples propiedades.
    * @param {Array} array - Array original a filtrar.
    * @param {string} searchTerm - Término de búsqueda.
    * @param {Array} searchFields - Campos del objeto donde buscar (opcional, si no se proporciona, busca en todas las propiedades string).
    * @param {boolean} caseSensitive - Si la búsqueda debe ser sensible a mayúsculas (default: false).
    * @returns {Array} Nuevo array con los elementos que coinciden con la búsqueda.
*/
function filterArray(array, searchTerm, searchFields = [], caseSensitive = false) {
    if (!array || !searchTerm) return array || [];
    
    const term = caseSensitive ? searchTerm : searchTerm.toLowerCase();
    const fieldsToSearch = searchFields.length > 0 ? searchFields : Object.keys(array[0] || {});
    
    return array.filter(item => {
        return fieldsToSearch.some(field => {
            if (!item[field]) return false;
            
            const fieldValue = typeof item[field] === 'string' 
                ? (caseSensitive ? item[field] : item[field].toLowerCase())
                : String(item[field]);
                
            return fieldValue.includes(term);
        });
    });
}

/**
 * Funcion para ordenar un arbol con las rubros mayores y auxiliares de funcionamiento, servicios a la deuda o ingresos
 * @param {array} accountsMayor - Cuentas mayores o agregadoras.
 * @param {array} rubrosJoin - cuentas auxiliares utilizadas.
 * @returns retora un array ordenado
 */
function ordenarArbol(accountsMayor, rubrosJoin){
    
    const filterAccounts = accountsMayor.map((element) => {
        let largeAccount = element.codigo.length;
        let a = (rubrosJoin.find((e) => e.codigo.substring(0, largeAccount) == element.codigo));
        return a != undefined ? element : ''
    });

    const shortenAccount = filterAccounts.filter((element) => element != '');
    const completeAccounts = rubrosJoin.concat(shortenAccount);

    return completeAccounts.sort((a, b) => a.codigo.localeCompare(b.codigo));
}


let previousStatus = true;
const checkOnlineStatus = async () => {
    try {
        const online = await fetch(base_url+"/assets/img/imagen_defecto.png", { cache: "no-store" });
        console.log(online.status);
        return online.status >= 200 && online.status < 300; // either true or false
    } catch (err) {
        return false; // definitely offline
    }
};


setInterval(async () => {
    const result = await checkOnlineStatus();
    const alerta = document.querySelector("#alertaContenido");
    const modalAlertas = document.querySelector("#modalAlertas");

    if (result !== previousStatus) {
        if (result) {
            Swal.fire({
                title: "Conexión restablecida!",
                icon: "success",
                allowOutsideClick: false,
                allowEscapeKey: false,      
                allowEnterKey: false,       
                showConfirmButton: false 
            });
            setTimeout(function() {  Swal.close(); }, 3000);
        } else {
            /* modalAlertas.classList.remove("d-none");
            alerta.innerHTML = "Sin conexión a internet"; */
            Swal.fire({
                title: "Sin conexión a internet!",
                icon: "warning",
                allowOutsideClick: false,
                allowEscapeKey: false,      
                allowEnterKey: false,       
                showConfirmButton: false 
            });
            /* Swal.fire("Atención", "Sin conexión a internet", "warning"); */
        }
        previousStatus = result;
    }
}, 3000);
