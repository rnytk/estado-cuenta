@extends('pdf.layouts.statement')

@section('document-pill', 'Estado de Cuenta de Crédito')
@section('document-period', 'Emitido el ' . $fecha_emision)

@section('cards')
    <table class="cards-table">
        <tr>
            <td class="card-left-wrap">
                <div class="card-assoc">
                    <table class="card-assoc-head">
                        <tr>
                            <td class="card-title">Datos del Asociado y Crédito</td>
                            <td style="text-align: right;">
                                <span class="status-pill">Crédito {{ $credito }}</span>
                            </td>
                        </tr>
                    </table>
                    <table class="assoc-grid">
                        <tr>
                            <td colspan="2">
                                <div class="field-label">Nombre Cliente(a)</div>
                                <div class="field-value-lg">{{ $cliente }}</div>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding-top: 6px; width: 50%;">
                                <div class="field-label">Código del Crédito</div>
                                <div class="field-value">{{ $credito }}</div>
                            </td>
                            <td style="padding-top: 6px; width: 50%;">
                                <div class="field-label">Fecha de Desembolso</div>
                                <div class="field-value">{{ $fecha_desembolso ? \Carbon\Carbon::parse($fecha_desembolso)->format('d/m/Y') : 'No disponible' }}</div>
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
            <td class="card-right-wrap">
                <div class="card-balance">
                    <div class="balance-label">Total Pagado</div>
                    <div class="balance-amount">Q {{ number_format($resumen['total_pagado'], 2) }}</div>
                    <table class="balance-meta balance-meta-three">
                        <tr>
                            <td>
                                <div class="balance-meta-label">Capital</div>
                                <div class="balance-meta-value">Q {{ number_format($resumen['capital'], 2) }}</div>
                            </td>
                            <td>
                                <div class="balance-meta-label">Interés</div>
                                <div class="balance-meta-value">Q {{ number_format($resumen['interes'], 2) }}</div>
                            </td>
                            <td>
                                <div class="balance-meta-label">Mora</div>
                                <div class="balance-meta-value">Q {{ number_format($resumen['mora'], 2) }}</div>
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>
@endsection

@section('section-title', 'Detalle de Pagos')
@section('section-meta', $resumen['cantidad_pagos'] . ' pagos registrados · Cifras expresadas en Quetzales (Q)')

@section('table')
    <table class="statement-table statement-table-credit">
        <thead>
            <tr>
                <th class="center" style="width: 8%;">No.</th>
                <th style="width: 14%;">Fecha</th>
                <th style="width: 24%;">Comprobante</th>
                <th class="number" style="width: 13%;">Capital</th>
                <th class="number" style="width: 13%;">Interés</th>
                <th class="number" style="width: 12%;">Mora</th>
                <th class="number" style="width: 16%;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($pagos as $index => $pago)
                <tr class="{{ $index % 2 === 1 ? 'even' : '' }}">
                    <td class="center">#{{ $pago['numero_pago'] ?? $loop->iteration }}</td>
                    <td>{{ \Carbon\Carbon::parse($pago['fecha_pago'])->format('d/m/Y') }}</td>
                    <td class="comprobante-cell">{{ $pago['pago_numero'] ?: '—' }}</td>
                    <td class="number">{{ number_format($pago['capital'], 2) }}</td>
                    <td class="number">{{ number_format($pago['interes'], 2) }}</td>
                    <td class="number">{{ number_format($pago['mora'], 2) }}</td>
                    <td class="total-cell">{{ number_format($pago['total_pago'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3">TOTAL</td>
                <td class="number">Q {{ number_format($resumen['capital'], 2) }}</td>
                <td class="number">Q {{ number_format($resumen['interes'], 2) }}</td>
                <td class="number">Q {{ number_format($resumen['mora'], 2) }}</td>
                <td class="number">Q {{ number_format($resumen['total_pagado'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
@endsection
