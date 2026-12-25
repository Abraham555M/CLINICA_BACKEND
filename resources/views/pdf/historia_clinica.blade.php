<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historia Clínica - Paciente #{{ str_pad($paciente->id_paciente, 6, '0', STR_PAD_LEFT) }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1f2937;
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
            padding: 18px;
        }
        .header {
            border-bottom: 2px solid #2563eb;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .header table {
            width: 100%;
        }
        .clinic-name {
            font-size: 18px;
            font-weight: bold;
            color: #1e40af;
            text-transform: uppercase;
        }
        .clinic-sub {
            font-size: 10px;
            color: #6b7280;
        }
        .doc-title {
            text-align: right;
        }
        .doc-number {
            font-size: 15px;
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
            margin-bottom: 8px;
        }
        .info-table td {
            padding: 3px 6px;
            vertical-align: top;
        }
        .info-label {
            font-weight: bold;
            color: #4b5563;
            width: 18%;
        }
        .info-value {
            color: #111827;
            width: 32%;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }
        .data-table th {
            background-color: #f3f4f6;
            color: #374151;
            font-weight: bold;
            text-align: left;
            padding: 6px 8px;
            border-bottom: 1.5px solid #d1d5db;
            font-size: 10px;
            text-transform: uppercase;
        }
        .data-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
        }
        .consulta-card {
            border: 1px solid #d1d5db;
            border-radius: 4px;
            padding: 10px;
            margin-bottom: 12px;
            page-break-inside: avoid;
        }
        .consulta-header {
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 5px;
            margin-bottom: 7px;
        }
        .consulta-header table {
            width: 100%;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-finalizada {
            background-color: #dcfce7;
            color: #15803d;
        }
        .badge-curso {
            background-color: #fef3c7;
            color: #b45309;
        }
        .badge-anulada {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        .field-row {
            margin-bottom: 5px;
        }
        .field-label {
            font-weight: bold;
            color: #374151;
        }
        .empty-note {
            color: #6b7280;
            font-style: italic;
            padding: 6px 4px;
        }
        .footer {
            margin-top: 24px;
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
            font-size: 9px;
            color: #9ca3af;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td style="width: 58%;">
                    <div class="clinic-name">Clínica Médica &amp; Dental</div>
                    <div class="clinic-sub">Atención Odontológica y Médica Especializada</div>
                    <div class="clinic-sub">RUC: 20123456789 | Tel: (01) 555-0199</div>
                </td>
                <td class="doc-title" style="width: 42%;">
                    <div class="doc-number">HISTORIA CLÍNICA</div>
                    <div style="font-size: 12px; font-weight: bold; color: #4b5563;">
                        HC-{{ str_pad($paciente->id_paciente, 6, '0', STR_PAD_LEFT) }}
                    </div>
                    <div style="font-size: 10px; color: #6b7280; margin-top: 3px;">
                        Emitido el: {{ now()->format('d/m/Y H:i') }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">1. Datos de Filiación del Paciente</div>
    <table class="info-table">
        <tr>
            <td class="info-label">Paciente:</td>
            <td class="info-value">{{ $historia['paciente']['nombre_completo'] }}</td>
            <td class="info-label">Documento:</td>
            <td class="info-value">{{ $historia['paciente']['doc_usuario'] ?? 'No registrado' }}</td>
        </tr>
        <tr>
            <td class="info-label">Fecha de Nac.:</td>
            <td class="info-value">
                {{ $historia['paciente']['fch_nac_paciente'] ?? 'No registrada' }}
                @if(!is_null($historia['paciente']['edad']))
                    ({{ $historia['paciente']['edad'] }} años)
                @endif
            </td>
            <td class="info-label">Género:</td>
            <td class="info-value">{{ $historia['paciente']['genero'] ?? 'No registrado' }}</td>
        </tr>
        <tr>
            <td class="info-label">Teléfono:</td>
            <td class="info-value">{{ $historia['paciente']['tel_paciente'] ?? 'No registrado' }}</td>
            <td class="info-label">Correo:</td>
            <td class="info-value">{{ $historia['paciente']['ema_usuario'] ?? 'No registrado' }}</td>
        </tr>
        @if($historia['paciente']['es_dependiente'] && $historia['paciente']['responsable'])
        <tr>
            <td class="info-label">Apoderado:</td>
            <td class="info-value" colspan="3">{{ $historia['paciente']['responsable'] }}</td>
        </tr>
        @endif
    </table>

    <div class="section-title">2. Antecedentes Médicos Activos</div>
    @if($antecedentes->isEmpty())
        <div class="empty-note">No se registran antecedentes médicos activos.</div>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 24%;">Tipo</th>
                    <th style="width: 58%;">Descripción</th>
                    <th style="width: 18%;">Fecha Registro</th>
                </tr>
            </thead>
            <tbody>
                @foreach($antecedentes as $ant)
                    <tr>
                        <td><strong>{{ $ant->tipoAntecedente?->nom_tipo_antecedente ?? 'General' }}</strong></td>
                        <td>{{ $ant->des_antecedente }}</td>
                        <td>{{ $ant->fch_antecedente?->format('d/m/Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if(count($historia['odontograma_actual']) > 0)
        <div class="section-title">3. Estado Actual del Odontograma</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 16%;">Pieza</th>
                    <th style="width: 26%;">Condición</th>
                    <th style="width: 40%;">Observación</th>
                    <th style="width: 18%;">Fecha</th>
                </tr>
            </thead>
            <tbody>
                @foreach($historia['odontograma_actual'] as $odo)
                    <tr>
                        <td><strong>{{ $odo['num_pieza_dental'] }}</strong> - {{ $odo['nom_pieza_dental'] }}</td>
                        <td>{{ $odo['nom_condicion_dental'] }}</td>
                        <td>{{ $odo['obs_registro_odontograma'] ?? '-' }}</td>
                        <td>{{ \Carbon\Carbon::parse($odo['fch_registro_odontograma'])->format('d/m/Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section-title">{{ count($historia['odontograma_actual']) > 0 ? '4' : '3' }}. Historial de Consultas Clínicas ({{ $consultas->count() }})</div>
    @if($consultas->isEmpty())
        <div class="empty-note">El paciente aún no cuenta con consultas clínicas registradas.</div>
    @else
        @foreach($consultas as $consulta)
            @php
                $badgeClass = match((int) $consulta->est_consulta) {
                    \App\Models\Consulta::ESTADO_FINALIZADA => 'badge-finalizada',
                    \App\Models\Consulta::ESTADO_ANULADA => 'badge-anulada',
                    default => 'badge-curso',
                };
            @endphp
            <div class="consulta-card">
                <div class="consulta-header">
                    <table>
                        <tr>
                            <td>
                                <strong>Consulta #{{ $consulta->id_consulta }}</strong>
                                — {{ $consulta->fch_consulta?->format('d/m/Y') }}
                                | Servicio: {{ $consulta->reserva?->servicio?->nom_servicio ?? 'Atención clínica' }}
                            </td>
                            <td style="text-align: right;">
                                <span class="badge {{ $badgeClass }}">
                                    {{ \App\Models\Consulta::getNombreEstado((int) $consulta->est_consulta) }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2" style="color: #4b5563; font-size: 10px;">
                                Profesional: Dr(a). {{ $consulta->reserva?->doctor?->usuario?->nom_usuario }} {{ $consulta->reserva?->doctor?->usuario?->ape_usuario }}
                                @if($consulta->reserva?->doctor?->cop_num_doctor)
                                    (C.O.P.: {{ $consulta->reserva->doctor->cop_num_doctor }})
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="field-row">
                    <span class="field-label">Motivo de consulta:</span> {{ $consulta->mot_consulta }}
                </div>
                <div class="field-row">
                    <span class="field-label">Diagnóstico:</span> {{ $consulta->dig_consulta ?? 'Pendiente de registro' }}
                </div>
                <div class="field-row">
                    <span class="field-label">Plan de tratamiento:</span> {{ $consulta->tra_consulta ?? 'Pendiente de registro' }}
                </div>
                @if($consulta->obs_consulta)
                    <div class="field-row">
                        <span class="field-label">Observaciones / Evolución:</span> {{ $consulta->obs_consulta }}
                    </div>
                @endif

                @php
                    $procsActivos = $consulta->procedimientoConsultas->where('est_procedimiento', '!=', \App\Models\ProcedimientoConsulta::ESTADO_ANULADO);
                @endphp
                @if($procsActivos->isNotEmpty())
                    <div class="field-row" style="margin-top: 6px;">
                        <span class="field-label">Procedimientos:</span>
                        <ul style="margin: 3px 0 0 16px; padding: 0;">
                            @foreach($procsActivos as $proc)
                                <li>
                                    {{ $proc->servicio?->nom_servicio ?? 'Procedimiento' }}
                                    @if($proc->piezaDental)
                                        (Pieza {{ $proc->piezaDental->num_pieza_dental }})
                                    @endif
                                    [{{ \App\Models\ProcedimientoConsulta::getNombreEstado((int) $proc->est_procedimiento) }}]
                                    — S/ {{ number_format((float) $proc->prc_apl_procedimiento, 2) }}
                                    @if($proc->obs_procedimiento)
                                        — <em>{{ $proc->obs_procedimiento }}</em>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($consulta->receta && $consulta->receta->recetaDetalles->isNotEmpty())
                    <div class="field-row" style="margin-top: 6px;">
                        <span class="field-label">Receta prescrita:</span>
                        <ul style="margin: 3px 0 0 16px; padding: 0;">
                            @foreach($consulta->receta->recetaDetalles as $det)
                                <li>
                                    <strong>{{ $det->medicamento?->nom_medicamento ?? 'Medicamento' }}</strong>:
                                    {{ $det->dos_med_receta_detalle }} | {{ $det->fre_med_receta_detalle }} | {{ $det->dur_med_receta_detalle }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endforeach
    @endif

    <div class="footer">
        Documento confidencial de uso clínico emitido por el sistema de gestión de la Clínica Médica &amp; Dental.
    </div>
</body>
</html>
