<?php headerAdmin($data); ?>
<input type="hidden" value = "<?=$data['tipo_pagina']?>" ref="pageType">
<input type="hidden" value = "<?=$data['consecutivo']?>" ref="intConsecutivo">
<div>
    <h2 class="titulos m-0">Liquidación de trámite nro. {{intConsecutivo}}</h2>
    <div class="d-flex">
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label" for="">Código:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                    <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
                    <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                </div>
            </div>
            <div class="form-control" v-if="strEstado =='R'">
                <label class="form-label">Tipo de movimiento:</label>
                <select v-model="selectMovimiento">
                    <option value="101">Crear documento</option>
                    <option value="301">Reversar documento</option>
                </select>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Estado:</label>
                <div>
                    <span class="badge" :class="[strEstado == 'S' ? 'badge-success' : strEstado == 'P' ? 'badge-primary' : 'badge-danger']">{{strEstado == 'S' ? 'Activo' : strEstado == 'P' ? 'Pagado' : strEstado == 'R' ? 'Reversado' : 'Anulado'}}</span>
                </div>
            </div>
            <div class="form-control" v-if="strEstado == 'P'">
                <label class="form-label">Nro. Comprobante de Ingreso:</label>
                <div class="d-flex">
                    <input type="number" class="text-center" :value="intIngresoInterno" disabled>
                    <button type="button" class="btn btn-primary" @click="mypop=window.open('trans-ingreso-interno-editar?id='+intIngresoInterno,'',''); mypop.focus();">Ver</button>
                </div>
            </div>
        </div>
    </div>
    <div v-if="selectMovimiento == 101">
        <div class="d-flex">
            <div class="w-50 d-flex">
                <div class="form-control">
                    <label class="form-label">Tipo de trámite:</label>
                    <select v-model="selectIngreso" disabled>
                        <option value="">Seleccione</option>
                        <option v-for="(data,index) in arrIngresos" :value="data.codigo" :key="index">{{data.nombre}}</option>
                    </select>
                </div>
                <div class="form-control w-25">
                    <label class="form-label">Fecha:</label>
                    <input type="date" v-model="strFecha" disabled>
                </div>
                <div class="form-control w-50">
                    <label class="form-label">Causación contable:</label>
                    <select v-model="selectCausacion" disabled>
                        <option value="1">Si</option>
                        <option value="2">No</option>
                    </select>
                </div>
                <div class="form-control ">
                    <label class="form-label">Medio de pago:</label>
                    <select v-model="selectMedioPago" disabled>
                        <option value="CSF">Con SF</option>
                        <option value="SSF">Sin SF</option>
                    </select>
                </div>
            </div>
            <div class="w-50 d-flex">
                <div class="form-control w-50">
                    <label class="form-label">Placa:</label>
                    <input type="text" v-model="objAuto.placa" disabled>
                </div>
                <div class="form-control">
                    <label class="form-label">Propietario:</label>
                    <div class="d-flex">
                        <input type="text" class="w-25 " disabled v-model="objTercero.cedulanit">
                        <input type="text" v-model="objTercero.nombre" disabled>
                    </div>
                </div>
            </div>
        </div>
        <div>
            <h2 class="titulos m-0">Detalle</h2>
            <div class="table-responsive" style="height:30vh">
                <table class="table table-hover">
                    <thead class="text-center">
                        <tr>
                            <th>Ingreso</th>
                            <th>Nombre Ingreso</th>
                            <th>Valor</th>
                        </tr>
                    </thead>
                    <tbody class="fw-normal ">
                        <tr v-for="(data,index) in arrIngresoDet" :key="index">
                            <td class="text-center">{{data.ingreso.codigo}}</td>
                            <td>{{data.ingreso.nombre}}</td>
                            <td class="text-right">{{formatMoney(data.valor)}}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2" class="fw-bold text-right">Total</td>
                            <td class="text-right">{{formatMoney(intTotal)}}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    <div v-if="selectMovimiento == 301">
        <h2 class="titulos m-0">Reversar liquidación de trámite</h2>
        <div class="w-100">
            <div class="d-flex">
                <div class="form-control">
                    <label class="form-label">Fecha :</label>
                    <input type="date" v-model="strFechaRev" disabled>
                </div>
                <div class="form-control pb-3">
                    <label class="form-label">No. de liquidación:</label>
                    <input type="text" v-model="objRev.codigo" disabled>
                </div>
            </div>
            <div class="d-flex">
                <div class="form-control">
                    <label class="form-label">Descripción <span class="text-danger fw-bolder">*</span>:</label>
                    <textarea rows="3" v-model="strConceptoRev" disabled></textarea>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>


