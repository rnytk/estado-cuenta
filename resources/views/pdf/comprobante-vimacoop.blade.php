<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 20px 28px; }
        * { box-sizing: border-box; }
        body {
            color: #111827;
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            margin: 0;
        }
        .watermark {
            color: #E2E5EA;
            font-size: 60px;
            font-weight: bold;
            left: 16%;
            position: fixed;
            top: 34%;
            transform: rotate(-38deg);
            z-index: -1;
        }
        .header-table { border-collapse: collapse; width: 100%; }
        .header-table td { padding: 0; vertical-align: middle; }
        .logo { height: 48px; width: auto; }
        .coop-info { font-size: 9.5px; line-height: 1.4; text-align: right; }
        .coop-title { font-size: 10px; }

        .chevron-strip { margin: 8px 0 14px; width: 100%; }
        .chevron-strip img { display: block; height: auto; width: 100%; }

        .meta-table { border-collapse: collapse; margin-bottom: 10px; width: 100%; }
        .meta-table td { padding: 0; vertical-align: top; }
        .agency-name { font-size: 10.5px; font-weight: bold; margin-bottom: 2px; text-transform: uppercase; }
        .agency-address { font-size: 10px; }
        .receipt-box { text-align: right; }
        .receipt-title { font-size: 10.5px; font-weight: bold; }
        .receipt-number { color: #C81E1E; font-size: 10px; font-weight: bold; margin-top: 2px; }

        .tx-bar { border-collapse: collapse; margin-bottom: 3px;  padding-top: 10px; width: 100%; }
        .tx-bar td { font-size: 9px; padding: 1px 0; vertical-align: top; }
        .tx-label { display: inline-block; padding-right: 8px; width: 120px; }
        .tx-value { display: inline-block; padding-right: 8px; }
        .tx-date-wrap { text-align: right; }
        .tx-date-label { padding-right: 14px; }

        .body-table { border-collapse: collapse; margin-bottom: 18px; width: 100%; }
        .body-table > tbody > tr > td { padding: 0; vertical-align: top; }
        .details-col { padding-right: 16px; width: 62%; }
        .body-table td.amounts-col { padding-top: 43px; width: 38%; }

        .details-table { border-collapse: collapse; width: 100%; }
        .details-table td { font-size: 10px; line-height: 1.35; padding: 2.5px 0; vertical-align: top; }
        .details-table td.detail-label { padding-right: 12px; text-align: right; width: 115px; }
        .details-table td.detail-value { padding-left: 4px; }

        .amounts-table { border-collapse: collapse; width: 100%; }
        .amounts-table td { font-size: 9px; padding: 2.5px 0; vertical-align: middle; }
        .amount-label { font-weight: bold; text-align: left; }
        .amount-val { text-align: right; width: 85px; }
        .dashed-cell { border-top: 1px dashed #111827; padding-top: 4px !important; }
        .dashed-bottom { border-bottom: 1px dashed #111827; padding-bottom: 4px !important; }
        .words-cell { font-size: 8.5px; padding-right: 8px; }
        .total-val { font-weight: bold; text-align: right; }

        .staff-block { font-size: 10px; line-height: 1.55; margin-bottom: 18px; }
        .resolution { font-size: 12px; font-weight: bold; line-height: 1.4; }
    </style>
</head>
<body>
    <div class="watermark">Reimpresión</div>

    <table class="header-table">
        <tr>
            <td style="width: 38%;">
                <img class="logo" src="{{ public_path('images/logo-katoki.png') }}" alt="Cooperativa Kato-Ki, R.L.">
            </td>
            <td class="coop-info" style="width: 62%;">
                <div class="coop-title">COOPERATIVA INTEGRAL DE AHORRO Y CRÉDITO</div>
                <div>&quot;KATO-KI&quot;, RESPONSABILIDAD LIMITADA</div>
                <div>1a. Ave. 2-50, zona 4, Chimaltenango, Chimaltenango. PBX: 7796-2366</div>
                <div>Nit.: 204033-6</div>
            </td>
        </tr>
    </table>

    <div class="chevron-strip">
        <img src="{{ public_path('images/cintillo-katoki.jpg') }}" alt="Cintillo Kato-Ki">
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 65%;">
                <div class="agency-name">AGENCIA {{ $agencia_codigo ?: '1' }}, {{ strtoupper($agencia_nombre ?: 'CENTRAL') }}</div>
                <div class="agency-address">{{ $agencia_direccion }}</div>
            </td>
            <td class="receipt-box" style="width: 35%;">
                <div class="receipt-title">COMPROBANTE DIGITAL</div>
                <div class="receipt-number">No. {{ $comprobante }}</div>
            </td>
        </tr>
    </table>

    <table class="tx-bar">
        <tr>
            <td style="width: 58%;">
                <span class="tx-label">Código de Transacción:</span>
                <span class="tx-value" >{{ $codigo_transaccion }}</span>
            </td>
            <td class="tx-date-wrap" style="width: 42%;">
                <span class="tx-date-label">Fecha y Hora:</span>
                <span>{{ $fecha_hora }}</span>
            </td>
        </tr>
    </table>

    <table class="body-table">
        <tr>
            <td class="details-col">
                <table class="details-table">
                    <tr>
                        <td class="detail-label">NOMBRE:</td>
                        <td class="detail-value">{{ $nombre }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">DIRECCIÓN:</td>
                        <td class="detail-value">{{ $direccion ?: '.' }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">CÓDIGO CUENTA:</td>
                        <td class="detail-value">{{ $codigo_cuenta }}</td>
                    </tr>
                    <tr>
                        <td class="detail-label">DESTINO:</td>
                        <td class="detail-value">{{ $destino ?: '.' }}</td>
                    </tr>
                </table>
            </td>
            <td class="amounts-col">
                <table class="amounts-table">
                    <tr>
                        <td class="amount-label">EFECTIVO:</td>
                        <td class="amount-val">{{ number_format($efectivo, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="amount-label">CHEQUE:</td>
                        <td class="amount-val">{{ $cheque == 0.0 ? '0' : number_format($cheque, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="words-cell" style="padding-top: 8px;">{{ $total_letras }}</td>
                        <td class="total-val dashed-cell dashed-bottom" style="padding-top: 8px;">{{ number_format($total, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="staff-block">
        <div>RECEPTOR PAGADOR: {{ $receptor_pagador ?: '—' }}</div>
        <div>REIMPRESO POR: {{ $reimpreso_por }}</div>
    </div>

    @if ($resolucion !== '')
        <div class="resolution">
            Resolución INGECOP - IGC-C-SALF-RESF-1641-2026 de fecha 09/10/2026 , autorizados del 100,001  al {{ number_format($numero_final) }}
        </div>
    @endif
</body>
</html>
