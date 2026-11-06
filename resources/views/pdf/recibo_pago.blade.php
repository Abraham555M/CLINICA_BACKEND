<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo de Pago #{{ str_pad($pago->id_pago, 6, '0', STR_PAD_LEFT) }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #333333;
            font-size: 12px;
            line-height: 1.5;
            margin: 0;
            padding: 20px;
        }
        .header {
            border-bottom: 2px solid #2563eb;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header table {
            width: 100%;
        }
        .header .clinic-name {
            font-size: 20px;
            font-weight: bold;
            color: #1e40af;
            text-transform: uppercase;
        }
        .header .clinic-sub {
            font-size: 11px;
            color: #6b7280;
        }
        .header .receipt-title {
            text-align: right;
        }
        .header .receipt-number {
            font-size: 16px;
            font-weight: bold;
            color: #2563eb;
        }
        .section-title {
            font-size: 13px;
            font-weight: bold;
            color: #1f2937;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 4px;
            margin-top: 15px;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .info-table {
            width: 100%;
            margin-bottom: 10px;
        }
        .info-table td {
            padding: 4px 0;
            vertical-align: top;
        }
        .info-label {
            width: 25%;
            font-weight: bold;
            color: #4b5563;
        }
        .info-value {
            width: 75%;
            color: #111827;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            margin-bottom: 15px;
        }
        .items-table th {
            background-color: #f3f4f6;
            color: #374151;
            font-weight: bold;
            text-align: left;
            padding: 8px 10px;
            border-bottom: 2px solid #d1d5db;
            font-size: 11px;
            text-transform: uppercase;
        }
        .items-table td {
            padding: 8px 10px;
            border-bottom: 1px solid #e5e7eb;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .total-box {
            margin-top: 10px;
            float: right;
            width: 45%;
        }
        .total-table {
            width: 100%;
            border-collapse: collapse;
        }
        .total-table td {
            padding: 6px 10px;
        }
        .total-label {
            font-weight: bold;
            color: #374151;
        }
        .total-amount {
            font-size: 16px;
            font-weight: bold;
            color: #1e40af;
            text-align: right;
        }
        .badge-paid {
            display: inline-block;
            background-color: #dcfce7;
            color: #15803d;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            text-transform: uppercase;
        }
        .footer {
            margin-top: 60px;
            border-top: 1px solid #e5e7eb;
            padding-top: 12px;
            font-size: 10px;
            color: #9ca3af;
            text-align: center;
            clear: both;
        }
    </style>
</head>
<body>

    <div class="header">
        <table>
            <tr>
                <td style="width: 55%;">
                    <div class="clinic-name">Clínica Médica & Dental</div>
                    <div class="clinic-sub">Atención Odontológica y Médica Especializada</div>
                    <div class="clinic-sub">RUC: 20123456789 | Tel: (01) 555-0199</div>
                    <div class="clinic-sub">Av. Principal 123, Lima - Perú</div>
                </td>
                <td class="receipt-title" style="width: 45%;">
                    <div class="receipt-number">RECIBO DE PAGO</div>
                    <div style="font-size: 13px; font-weight: bold; color: #4b5563;">N° REC-{{ str_pad($pago->id_pago, 6, '0', STR_PAD_LEFT) }}</div>
                    <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">
                        Fecha de Emisión: {{ $pago->fch_rev_pago ? $pago->fch_rev_pago->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }}
                    </div>
                    <div style="margin-top: 6px;">
                        <span class="badge-paid">PAGADO / APROBADO</span>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">Datos del Paciente</div>
    <table class="info-table">
        <tr>
            <td class="info-label">Paciente:</td>
            <td class="info-value">
                {{ $pago->reserva?->paciente?->usuario?->nom_usuario }} {{ $pago->reserva?->paciente?->usuario?->ape_usuario }}
            </td>
        </tr>
        <tr>
            <td class="info-label">N° Documento (DNI):</td>
            <td class="info-value">
                {{ $pago->reserva?->paciente?->usuario?->doc_usuario ?? 'No registrado' }}
            </td>
        </tr>
        <tr>
            <td class="info-label">Teléfono:</td>
            <td class="info-value">
                {{ $pago->reserva?->paciente?->tel_paciente ?? 'No registrado' }}
            </td>
        </tr>
    </table>

    <div class="section-title">Detalles de la Cita Médica / Servicio</div>
    <table class="info-table">
        <tr>
            <td class="info-label">Profesional:</td>
            <td class="info-value">
                Dr(a). {{ $pago->reserva?->doctor?->usuario?->nom_usuario }} {{ $pago->reserva?->doctor?->usuario?->ape_usuario }}
                @if($pago->reserva?->doctor?->cop_num_doctor)
                    (C.O.P.: {{ $pago->reserva->doctor->cop_num_doctor }})
                @endif
            </td>
        </tr>
        <tr>
            <td class="info-label">Fecha y Hora de Cita:</td>
            <td class="info-value">
                {{ $pago->reserva?->fch_reserva ? $pago->reserva->fch_reserva->format('d/m/Y') : '' }} a las {{ substr($pago->reserva?->hor_reserva ?? '', 0, 5) }} hrs
            </td>
        </tr>
        <tr>
            <td class="info-label">Cód. Reserva:</td>
            <td class="info-value">
                #{{ $pago->id_reserva }}
            </td>
        </tr>
    </table>

    <div class="section-title">Detalle del Cobro</div>
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 10%;">Item</th>
                <th style="width: 55%;">Descripción del Servicio</th>
                <th style="width: 15%; text-align: center;">Cantidad</th>
                <th style="width: 20%; text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>01</td>
                <td>
                    <strong>{{ $pago->reserva?->servicio?->nom_servicio ?? 'Servicio Clínico' }}</strong>
                    <div style="font-size: 10px; color: #6b7280;">Atención odontológica/médica programada</div>
                </td>
                <td class="text-center">1</td>
                <td class="text-right">S/ {{ number_format($pago->mnt_pago, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="total-box">
        <table class="total-table">
            <tr>
                <td class="total-label">Subtotal:</td>
                <td class="text-right" style="color: #4b5563;">S/ {{ number_format($pago->mnt_pago, 2) }}</td>
            </tr>
            <tr style="border-top: 1px solid #e5e7eb;">
                <td class="total-label" style="font-size: 13px;">TOTAL PAGADO:</td>
                <td class="total-amount">S/ {{ number_format($pago->mnt_pago, 2) }}</td>
            </tr>
        </table>
    </div>

    <div style="clear: both; margin-top: 25px;">
        <div class="section-title">Información de Transacción</div>
        <table class="info-table">
            <tr>
                <td class="info-label">Forma de Pago:</td>
                <td class="info-value"><strong>{{ $pago->met_pago }}</strong></td>
            </tr>
            @if($pago->num_ope_pago)
            <tr>
                <td class="info-label">N° de Operación:</td>
                <td class="info-value">{{ $pago->num_ope_pago }}</td>
            </tr>
            @endif
            <tr>
                <td class="info-label">Canal / Pasarela:</td>
                <td class="info-value">{{ $pago->pas_pago }}</td>
            </tr>
            <tr>
                <td class="info-label">Atendido / Registrado por:</td>
                <td class="info-value">
                    {{ $pago->usuarioRevisor ? $pago->usuarioRevisor->nom_usuario . ' ' . $pago->usuarioRevisor->ape_usuario : 'Sistema' }}
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Este documento es un comprobante de control interno emitido por el sistema clínico.<br>
        ¡Gracias por confiar en nuestra clínica para el cuidado de su salud!
    </div>

</body>
</html>
