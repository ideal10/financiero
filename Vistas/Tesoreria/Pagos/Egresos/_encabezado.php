        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Orden de pago:</label>
                <input type="text" class="text-center" :value="objEgreso.order" readonly>
            </div>
            <div class="form-control w-60">
                <label class="form-label">Beneficiario:</label>
                <input type="text" :value="objEgreso.third_party + ' - ' + objEgreso.third_party_name" readonly>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Pago:</label>
                <input type="text" :value="objEgreso.payment_label + (objEgreso.document ? ': ' + objEgreso.document : '')" readonly>
            </div>
        </div>
        <div class="d-flex flex-wrap">
            <div class="form-control w-40">
                <label class="form-label">{{ objEgreso.medium ? 'Medio de pago' : 'Cuenta' }}:</label>
                <input type="text" :value="objEgreso.medium || [objEgreso.bank.number, objEgreso.bank.account, objEgreso.bank.name].filter(Boolean).join(' - ')" readonly>
            </div>
            <div class="form-control w-20">
                <label class="form-label">Valor orden:</label>
                <input type="text" class="text-right" :value="'$' + $formatNumber(objEgreso.order_value)" readonly>
            </div>
            <div class="form-control w-20">
                <label class="form-label">Retenciones:</label>
                <input type="text" class="text-right" :value="'$' + $formatNumber(objEgreso.withholdings_value)" readonly>
            </div>
            <div class="form-control w-20">
                <label class="form-label">Valor pagado:</label>
                <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(objEgreso.paid_value)" readonly>
            </div>
        </div>
