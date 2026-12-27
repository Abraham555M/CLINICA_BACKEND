<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Receta Médica #{{ str_pad($receta->id_receta, 6, '0', STR_PAD_LEFT) }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1f2937;
            font-size: 12px;
            line-height: 1.5;
            margin: 0;
            padding: 20px;
        }
        .header {
            border-bottom: 2px solid #2563eb;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .header table {
            width: 100%;
        }
        .clinic-name {
            font-size: 20px;
            font-weight: bold;
            color: #1e40af;
            text-transform: uppercase;
        }
        .clinic-sub {
            font-size: 11px;
            color: #6b7280;
        }
        .rx-title {
            text-align: right;
        }
        .rx-number {
            font-size: 16px;
            font-weight: bold;
            color: #2563eb;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #1e3a8a;
            background-color: #eff6ff;
            border-left: 3px solid #2563eb;
            padding: 5px 8px;
            margin-top: 14px;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .info-table td {
            padding: 4px 6px;
            vertical-align: top;
        }
        .info-label {
            font-weight: bold;
            color: #4b5563;
            width: 20%;
        }
        .info-value {
            color: #111827;
            width: 30%;
        }
        .rx-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            margin-bottom: 14px;
        }
        .rx-table th {
            background-color: #f3f4f6;
            color: #374151;
            font-weight: bold;
            text-align: left;
            padding: 8px;
            border-bottom: 2px solid #d1d5db;
            font-size: 10px;
            text-transform: uppercase;
        }
        .rx-table td {
            padding: 8px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
        }
        .indications-box {
            border: 1px solid #bfdbfe;
            background-color: #f8fafc;
            border-radius: 4px;
            padding: 10px 12px;
            margin-top: 10px;
        }
        .signature-block {
            margin-top: 55px;
            text-align: right;
        }
        .signature-line {
            display: inline-block;
            width: 240px;
            border-top: 1px solid #374151;
            padding-top: 6px;
            text-align: center;
        }
        .footer {
            margin-top: 40px;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
            font-size: 10px;
            color: #9ca3af;
            text-align: center;
        }
    </style>
</head>
<body>
    @php
        $paciente = $receta->consulta?->reserva?->paciente;
        $doctor = $receta->consulta?->reserva?->doctor;
    @endphp

    <div class="header">
        <table>
            <tr>
                <td style="width: 58%;">
                    <div class="clinic-name">Clínica Médica &amp; Dental</div>
                    <div class="clinic-sub">Atención Odontológica y Médica Especializada</div>
                    <div class="clinic-sub">RUC: 20123456789 | Tel: (01) 555-0199</div>
                    <div class="clinic-sub">Av. Principal 123, Lima - Perú</div>
                </td>
                <td class="rx-title" style="width: 42%;">
                    <div class="rx-number">RECETA MÉDICA (Rp.)</div>
                    <div style="font-size: 13px; font-weight: bold; color: #4b5563;">
                        N° RX-{{ str_pad($receta->id_receta, 6, '0', STR_PAD_LEFT) }}
                    </div>
                    <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">
                        Fecha de Emisión: {{ $receta->fch_receta?->format('d/m/Y') ?? now()->format('d/m/Y') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">Datos del Paciente</div>
    <table class="info-table">
        <tr>
            <td class="info-label">Paciente:</td>
            <td class="info-value">{{ $paciente?->usuario?->nom_usuario }} {{ $paciente?->usuario?->ape_usuario }}</td>
            <td class="info-label">Documento:</td>
            <td class="info-value">{{ $paciente?->usuario?->doc_usuario ?? 'No registrado' }}</td>
        </tr>
        <tr>
            <td class="info-label">Edad:</td>
            <td class="info-value">{{ $paciente?->fch_nac_paciente ? $paciente->fch_nac_paciente->age . ' años' : 'No registrada' }}</td>
            <td class="info-label">Consulta Ref.:</td>
            <td class="info-value">#{{ $receta->id_consulta }}</td>
        </tr>
        @if($receta->consulta?->dig_consulta)
        <tr>
            <td class="info-label">Diagnóstico:</td>
            <td class="info-value" colspan="3">{{ $receta->consulta->dig_consulta }}</td>
        </tr>
        @endif
    </table>

    <div class="section-title">Prescripción de Medicamentos (Rp.)</div>
    <table class="rx-table">
        <thead>
            <tr>
                <th style="width: 6%;">#</th>
                <th style="width: 36%;">Medicamento / Presentación</th>
                <th style="width: 18%;">Dosis</th>
                <th style="width: 20%;">Frecuencia</th>
                <th style="width: 20%;">Duración</th>
            </tr>
        </thead>
        <tbody>
            @foreach($receta->recetaDetalles as $idx => $det)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $det->medicamento?->nom_medicamento ?? 'Medicamento' }}</strong>
                        @if($det->medicamento?->con_medicamento)
                            {{ $det->medicamento->con_medicamento }}{{ $det->medicamento->unidad_medida?->abr_unidad_medida ?? '' }}
                        @endif
                        @if($det->medicamento?->presentacion?->nom_presentacion)
                            <div style="font-size: 10px; color: #6b7280;">
                                {{ $det->medicamento->presentacion->nom_presentacion }}
                            </div>
                        @endif
                    </td>
                    <td>{{ $det->dos_med_receta_detalle }}</td>
                    <td>{{ $det->fre_med_receta_detalle }}</td>
                    <td>{{ $det->dur_med_receta_detalle }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">Indicaciones Generales</div>
    <div class="indications-box">
        {{ $receta->ind_receta }}
    </div>

    <div class="signature-block">
        <div class="signature-line">
            <strong>Dr(a). {{ $doctor?->usuario?->nom_usuario }} {{ $doctor?->usuario?->ape_usuario }}</strong><br>
            @if($doctor?->cop_num_doctor)
                <span style="font-size: 10px; color: #4b5563;">C.O.P.: {{ $doctor->cop_num_doctor }}</span>
            @endif
        </div>
    </div>

    <div class="footer">
        Siga estrictamente las dosis y horarios indicados por su profesional tratante. No se automedique.<br>
        Documento emitido por el sistema clínico de Clínica Médica &amp; Dental.
    </div>
</body>
</html>
