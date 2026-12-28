<?php
/**
 * Las columnas del formato y la columna de cada cuenta, en dos pestañas: va en
 * Crear y Ver. Datos y métodos:
 * assets/js/Informes/Contabilidad/exogena_formatos.js.
 */
?>
        <div class="d-flex justify-between align-items-center gap-2 mb-2">
            <div class="segmentado w-50" role="tablist" aria-label="Partes de la configuración">
                <button type="button" role="tab" class="text-nowrap" :class="{ 'segmentado--activo': intPestana === 1 }" :aria-selected="String(intPestana === 1)" @click="intPestana = 1">1. Columnas ({{ arrColumnasVisibles.length }} visibles)</button>
                <button type="button" role="tab" class="text-nowrap" :class="{ 'segmentado--activo': intPestana === 2 }" :aria-selected="String(intPestana === 2)" @click="intPestana = 2">2. Cuentas ({{ intAsignadas }} de {{ arrCuentas.length }} con columna)</button>
            </div>
            <span class="celda-secundaria">{{ intPestana === 1 ? 'Principal: valor límite mayor que cero. Las demás solo suman en los comprobantes donde se movió una principal.' : 'Solo se ofrecen las columnas calculadas visibles.' }}</span>
        </div>
        <div class="nav-tabs-content">
            <div class="nav-content" role="tabpanel" :class="{ active: intPestana === 1 }">
                <div class="table-responsive">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Columna</th>
                                <th style="width: 1%">Tipo</th>
                                <th style="width: 1%">Visible</th>
                                <th style="width: 180px">Valor límite</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="columna in arrColumnas" :key="columna.id">
                                <td><label :for="'columna' + columna.id">{{ columna.name }}</label></td>
                                <td class="text-center text-nowrap celda-secundaria">{{ columna.calculated ? 'Calculada' : 'Fija' }}</td>
                                <td class="text-center"><input type="checkbox" :id="'columna' + columna.id" v-model="columna.visible" :disabled="!isEditable" @change="cambiarVisible(columna)"></td>
                                <td>
                                    <div v-if="columna.calculated && columna.visible" class="form-control p-0">
                                        <input type="text" class="text-right" inputmode="numeric" maxlength="10" v-model="columna.limit" :disabled="!isEditable" :aria-label="'Valor límite de ' + columna.name" @input="columna.limit = columna.limit.replace(/\D/g, '')">
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="nav-content" role="tabpanel" :class="{ active: intPestana === 2 }">
                <div class="table-responsive">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Concepto</th>
                                <th>Cuenta</th>
                                <th style="width: 1%" class="text-nowrap">Valor que toma</th>
                                <th style="width: 35%">Columna calculada</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="cuenta in arrCuentas" :key="cuenta.concept + '|' + cuenta.account">
                                <td>{{ cuenta.concept }}<div class="celda-secundaria">{{ cuenta.concept_name }}</div></td>
                                <td>{{ cuenta.account }}<div class="celda-secundaria">{{ cuenta.name }}</div></td>
                                <td class="text-center text-nowrap">{{ cuenta.type_label }}</td>
                                <td>
                                    <div class="form-control p-0">
                                        <select v-model.number="cuenta.column" :disabled="!isEditable" :aria-label="'Columna de la cuenta ' + cuenta.account">
                                            <option :value="0">Sin columna</option>
                                            <option v-for="columna in arrCalculadasVisibles" :key="columna.id" :value="columna.id">{{ columna.name }}</option>
                                        </select>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!arrCuentas.length">
                                <td colspan="4" class="text-center">{{ strFormato ? 'Los conceptos de este formato no tienen cuentas activas: agréguelas en Configurar conceptos.' : 'Escoja primero el formato.' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
