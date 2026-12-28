<?php /** Los filtros propios de Buscar: el banco y el tipo de cuenta. */ ?>
        <div class="form-control campo-md">
            <label class="form-label" for="banco">Banco</label>
            <select id="banco" v-model="objPropios.bank">
                <option value="">Todos</option>
                <option v-for="banco in arrBancos" :key="banco.code" :value="banco.code">{{ banco.name }} ({{ banco.cantidad }})</option>
            </select>
        </div>
        <div class="form-control campo-sm">
            <label class="form-label" for="tipo">Tipo</label>
            <select id="tipo" v-model="objPropios.type">
                <option value="">Todos</option>
                <option value="Ahorros">Ahorros</option>
                <option value="Corriente">Corriente</option>
            </select>
        </div>
