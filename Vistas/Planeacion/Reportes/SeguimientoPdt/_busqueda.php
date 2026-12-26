<?php
/**
 * La búsqueda por texto y las listas del plan, de los dos seguimientos al PDT.
 */
?>
            <div class="form-control campo-lg">
                <label class="form-label" for="pdt-texto">Buscar</label>
                <input type="search" id="pdt-texto" :placeholder="strAyudaTexto" v-model="objFiltros.texto" @change="generar()">
            </div>
            <div v-for="lista in listas" :key="lista.campo" class="form-control campo-md">
                <label class="form-label" :for="'pdt-' + lista.campo">{{ lista.nombre }}</label>
                <select :id="'pdt-' + lista.campo" v-model="objFiltros[lista.campo]" @change="lista.campo === 'sector' ? cambiarSector() : generar()">
                    <option value="">{{ lista.todos }}</option>
                    <option v-for="opcion in opcionesDe(lista)" :key="opcion.codigo" :value="opcion.codigo">{{ opcion.nombre }}</option>
                </select>
            </div>
