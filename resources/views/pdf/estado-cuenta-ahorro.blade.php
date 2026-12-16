@extends('pdf.layouts.statement')

@section('document-pill', 'Estado de Cuenta de Ahorro')

@section('document-period')
    Periodo:
    @if ($fecha_desde && $fecha_hasta)
        {{ \Carbon\Carbon::parse($fecha_desde)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($fecha_hasta)->format('d/m/Y') }}
    @else
        Todos los movimientos
    @endif
@endsection

@section('cards')
    @include('pdf.partials.savings-cards')
@endsection

@section('section-title', 'Detalle de Movimientos')
@section('section-meta', $resumen['cantidad_movimientos'] . ' registros en el periodo · Cifras expresadas en Quetzales (Q)')

@section('table')
    <table class="statement-table">
        <thead>
            <tr>
                <th style="width: 11%;">Fecha</th>
                <th style="width: 9%;">Pago</th>
                <th style="width: 14%;">Comprobante</th>
                <th style="width: 14%;">Boleta Banco</th>
                <th style="width: 28%;">Referencia</th>
                <th class="number" style="width: 12%;">Monto</th>
                <th class="number" style="width: 12%;">Saldo</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($movimientos as $index => $movimiento)
                @php
                    $pago = strtoupper(trim($movimiento['pago'] ?? ''));
                    $typeClass = match ($pago) {
                        'TR' => 'type-tr',
                        'NC' => 'type-nc',
                        default => 'type-default',
                    };
                @endphp
                <tr class="{{ $index % 2 === 1 ? 'even' : '' }}">
                    <td>{{ \Carbon\Carbon::parse($movimiento['fecha_movimiento'])->format('d/m/Y') }}</td>
                    <td class="{{ $typeClass }}">{{ $movimiento['pago'] ?: '—' }}</td>
                    <td>{{ $movimiento['comprobante'] ?: '—' }}</td>
                    <td>{{ $movimiento['boleta_banco'] ?: '—' }}</td>
                    <td>{{ $movimiento['referencia'] ?: '—' }}</td>
                    <td class="number">{{ number_format($movimiento['monto'], 2) }}</td>
                    <td class="saldo">{{ number_format($movimiento['saldo'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6">SALDO AL CORTE</td>
                <td class="number">Q {{ number_format($resumen['saldo_actual'], 2) }}</td>
            </tr>
        </tfoot>
    </table>
@endsection
