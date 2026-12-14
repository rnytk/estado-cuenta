<table class="cards-table">
    <tr>
        <td class="card-left-wrap">
            <div class="card-assoc">
                <table class="card-assoc-head">
                    <tr>
                        <td class="card-title">Datos del Asociado</td>
                        <td style="text-align: right;">
                            @if (strtoupper($estado_ahorro ?? 'A') === 'C')
                                <span class="status-closed">Cuenta Cancelada</span>
                            @else
                                <span class="status-active">Cuenta Activa</span>
                            @endif
                        </td>
                    </tr>
                </table>
                <table class="assoc-grid">
                    <tr>
                        <td style="width: 65%;">
                            <div class="field-label">Nombre Cliente(a)</div>
                            <div class="field-value-lg">{{ $asociado }}</div>
                        </td>
                        <td style="width: 35%;">
                            <div class="field-label">DPI</div>
                            <div class="field-value">{{ $dpi ?: '—' }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" style="padding-top: 6px;">
                            <div class="field-label">Dirección</div>
                            <div class="field-value">{{ $direccion ?: '—' }}</div>
                        </td>
                    </tr>
                </table>
            </div>
        </td>
        <td class="card-right-wrap">
            <div class="card-balance">
                <div class="balance-label">Saldo al Corte</div>
                <div class="balance-amount">Q {{ number_format($resumen['saldo_actual'], 2) }}</div>
                <table class="balance-meta">
                    <tr>
                        <td>
                            <div class="balance-meta-label">Cuenta de Ahorro</div>
                            <div class="balance-meta-value">{{ $cuenta }}</div>
                        </td>
                        <td>
                            <div class="balance-meta-label">Fecha de Apertura</div>
                            <div class="balance-meta-value">{{ $fecha_apertura ? \Carbon\Carbon::parse($fecha_apertura)->format('d/m/Y') : 'No disponible' }}</div>
                        </td>
                    </tr>
                </table>
            </div>
        </td>
    </tr>
</table>
