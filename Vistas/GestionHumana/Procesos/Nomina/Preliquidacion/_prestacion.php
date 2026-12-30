<?php
/**
 * Otros pagos: la cuenta de un pago que calcula el sistema y el motivo si se paga otro valor,
 * en Crear y en Ver. Datos y métodos: assets/js/GestionHumana/Procesos/Nomina/preliquidacion.js.
 */
?>
                            <td v-if="objNormaPrestacion">
                                <div>{{ calculoDe(data).cuenta || 'Se escribió a mano.' }}</div>
                                <div v-if="calculoDe(data).aviso" class="text-danger">{{ calculoDe(data).aviso }}</div>
                                <div v-if="isOtroValor(data)" class="form-control m-0">
                                    <label class="form-label" :for="'motivo'+index">El calculado es <strong>{{ formatMoney(calculoDe(data).valor) }}</strong>. ¿Por qué se paga otro?<span class="text-danger fw-bolder">*</span></label>
                                    <input type="text" :id="'motivo'+index" maxlength="250" placeholder="Ej. Liquidación de retiro" v-model.trim="data.motivo">
                                </div>
                            </td>
