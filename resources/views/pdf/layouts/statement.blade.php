<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 18px 24px; }
        * { box-sizing: border-box; }
        body {
            color: #1B1B1F;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            margin: 0;
        }
        .top-bar { border-collapse: collapse; margin-bottom: 14px; width: 100%; }
        .top-bar td { height: 7px; padding: 0; }
        .bar-blue { background: #071d49; width: 75%; }
        .bar-green { background: #4c8c2b; width: 25%; }
        .content { padding: 0; }

        .header-table { border-bottom: 1px solid #C5C6D0; border-collapse: collapse; margin-bottom: 14px; width: 100%; }
        .header-table td { padding: 0 0 12px; vertical-align: middle; }
        .logo-box {
            background: #EBF5E6;
            border-radius: 6px;
            display: inline-block;
            padding: 6px 10px;
            text-align: center;
            vertical-align: middle;
        }
        .logo-box img { height: 34px; width: auto; }
        .brand-text { display: inline-block; margin-left: 10px; vertical-align: middle; }
        .brand-eyebrow { color: #1D5200; font-size: 8px; font-weight: bold; letter-spacing: 0.6px; text-transform: uppercase; }
        .brand-title { color: #071d49; font-size: 16px; font-weight: bold; margin-top: 2px; }

        .header-right { text-align: right; }
        .doc-pill {
            background: #EEF0FF;
            border-radius: 3px;
            color: #071d49;
            display: inline-block;
            font-size: 8px;
            font-weight: bold;
            letter-spacing: 0.5px;
            padding: 3px 8px;
            text-transform: uppercase;
        }
        .doc-subtitle { color: #1B1B1F; font-size: 12px; font-weight: bold; margin: 4px 0 2px; }
        .doc-period { color: #44464F; font-size: 8.5px; margin: 0; }

        .cards-table { border-collapse: separate; border-spacing: 0; margin-bottom: 16px; width: 100%; }
        .card-left-wrap { padding-right: 8px; vertical-align: top; width: 58%; }
        .card-right-wrap { padding-left: 8px; vertical-align: top; width: 42%; }

        .card-assoc {
            background: #F5F3F7;
            border: 1px solid #C5C6D0;
            border-radius: 6px;
            padding: 12px 14px;
        }
        .card-assoc-head { border-bottom: 1px solid #C5C6D0; border-collapse: collapse; margin-bottom: 8px; width: 100%; }
        .card-assoc-head td { padding: 0 0 6px; vertical-align: middle; }
        .card-title { color: #071d49; font-size: 9.5px; font-weight: bold; letter-spacing: 0.4px; text-transform: uppercase; }
        .status-pill, .status-active { background: #EBF5E6; border-radius: 3px; color: #1D5200; font-size: 8px; font-weight: bold; padding: 2px 7px; }
        .status-closed { background: #FFDAD6; border-radius: 3px; color: #93000A; font-size: 8px; font-weight: bold; padding: 2px 7px; }

        .assoc-grid { border-collapse: collapse; width: 100%; }
        .assoc-grid td { padding: 3px 6px 3px 0; vertical-align: top; }
        .field-label { color: #44464F; font-size: 7.5px; font-weight: bold; letter-spacing: 0.4px; text-transform: uppercase; }
        .field-value-lg { color: #1B1B1F; font-size: 10.5px; font-weight: bold; margin-top: 1px; }
        .field-value { color: #1B1B1F; font-size: 9px; margin-top: 1px; }

        .card-balance {
            background: #071d49;
            border-radius: 6px;
            color: #FFFFFF;
            padding: 12px 14px;
        }
        .balance-label { color: #EEF0FF; font-size: 8px; font-weight: bold; letter-spacing: 0.5px; text-transform: uppercase; }
        .balance-amount { color: #FFFFFF; font-size: 21px; font-weight: bold; margin: 4px 0 10px; }
        .balance-meta { border-top: 1px solid #757780; border-collapse: collapse; width: 100%; }
        .balance-meta td { padding: 7px 6px 0 0; vertical-align: top; width: 50%; }
        .balance-meta-three td { width: 33.33%; }
        .balance-meta-label { color: #EEF0FF; font-size: 7.5px; font-weight: bold; letter-spacing: 0.4px; text-transform: uppercase; }
        .balance-meta-value { color: #FFFFFF; font-size: 9.5px; font-weight: bold; margin-top: 2px; }
        .balance-meta-three .balance-meta-value { font-size: 9px; }

        .section-head { border-collapse: collapse; margin-bottom: 8px; width: 100%; }
        .section-head td { padding: 0; vertical-align: middle; }
        .dot { background: #4c8c2b; border-radius: 999px; display: inline-block; height: 7px; margin-right: 6px; vertical-align: middle; width: 7px; }
        .section-title { color: #071d49; font-size: 9.5px; font-weight: bold; letter-spacing: 0.4px; text-transform: uppercase; vertical-align: middle; }
        .section-meta { color: #44464F; font-size: 8px; text-align: right; }

        .statement-table { border: 1px solid #C5C6D0; border-collapse: collapse; font-size: 8px; table-layout: fixed; width: 100%; }
        .statement-table-credit { font-size: 8.5px; }
        .statement-table thead { display: table-header-group; }
        .statement-table th {
            background: #071d49;
            color: #FFFFFF;
            font-size: 7.5px;
            font-weight: bold;
            letter-spacing: 0.4px;
            padding: 7px 6px;
            text-align: left;
            text-transform: uppercase;
        }
        .statement-table td {
            border-top: 1px solid #E2E2E8;
            color: #1B1B1F;
            overflow-wrap: break-word;
            padding: 5px 6px;
            vertical-align: middle;
            white-space: normal;
            word-wrap: break-word;
        }
        .statement-table tbody tr.even td { background: #F5F3F7; }
        .statement-table .number { text-align: right; }
        .statement-table .center { text-align: center; }
        .statement-table .saldo, .statement-table .total-cell { color: #071d49; font-weight: bold; text-align: right; }
        .comprobante-cell { color: #071d49; font-weight: bold; }
        .type-default { color: #1B1B1F; font-weight: bold; }
        .type-tr { color: #071d49; font-weight: bold; }
        .type-nc { color: #1D5200; font-weight: bold; }

        .statement-table tfoot td {
            background: #EEF0FF;
            border-top: 2px solid #071d49;
            color: #071d49;
            font-size: 9px;
            font-weight: bold;
            padding: 7px 6px;
        }
        tr { page-break-inside: avoid; }

        .doc-footer { border-top: 1px solid #C5C6D0; border-collapse: collapse; margin-top: 14px; width: 100%; }
        .doc-footer td { color: #44464F; font-size: 7.5px; padding-top: 8px; }
        .doc-footer .right { text-align: right; }
    </style>
</head>
<body>
    <table class="top-bar">
        <tr>
            <td class="bar-blue"></td>
            <td class="bar-green"></td>
        </tr>
    </table>

    <div class="content">
        <table class="header-table">
            <tr>
                <td>
                    <div class="logo-box">
                        <img src="{{ public_path('images/logo-katoki.png') }}" alt="Cooperativa Kato-Ki, R.L.">
                    </div>
                    <div class="brand-text">
                        <div class="brand-eyebrow">Cooperativa de Ahorro y Crédito</div>
                        <div class="brand-title">COOPERATIVA KATO-KI, R.L.</div>
                    </div>
                </td>
                <td class="header-right">
                    <span class="doc-pill">@yield('document-pill')</span>
                    <div class="doc-subtitle">@yield('document-subtitle', 'KATOKI, R.L.')</div>
                    <p class="doc-period">@yield('document-period')</p>
                </td>
            </tr>
        </table>

        @yield('cards')

        <table class="section-head">
            <tr>
                <td>
                    <span class="dot"></span>
                    <span class="section-title">@yield('section-title')</span>
                </td>
                <td class="section-meta">
                    @yield('section-meta')
                </td>
            </tr>
        </table>

        @yield('table')

        <table class="doc-footer">
            <tr>
                <td>Documento generado electrónicamente · Emitido el {{ $fecha_emision }}</td>
                <td class="right">Cooperativa Kato-Ki, R.L. · Uso informativo para el asociado</td>
            </tr>
        </table>
    </div>
</body>
</html>
