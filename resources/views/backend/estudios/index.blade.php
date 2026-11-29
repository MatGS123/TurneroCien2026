@extends('adminlte::page')

@section('title', 'Documentos')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1>Documentos</h1>
    </div>
</div>
@stop

@section('content')
@if ($errors->any())
<div class="alert alert-danger">
    <ul class="mb-0">
        @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

@if(session('success'))
<div class="alert alert-success alert-dismissible">
    <button type="button" class="close" data-dismiss="alert">&times;</button>
    {{ session('success') }}
</div>
@endif

<div class="row">
    <div class="col-md-4">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">Cargar documento</h3>
            </div>
            <form action="{{ route('estudios.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="card-body">
                    <div class="form-group">
                        <label for="appointment_id">Seleccionar paciente (turno)</label>
                        <select id="appointment_id" name="appointment_id" class="form-control" required>
                            <option value="">— Seleccionar paciente —</option>
                            @foreach($appointments as $app)
                                <option value="{{ $app->id }}">{{ $app->name }} ({{ $app->date }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="nombre_estudio">Nombre del documento</label>
                        <input id="nombre_estudio" type="text" name="nombre_estudio" class="form-control" placeholder="Ej.: Informe de espirometría" value="{{ old('nombre_estudio') }}" required>
                    </div>
                    <div class="form-group">
                        <label for="archivo_pdf">Archivo</label>
                        <div class="input-group">
                            <div class="custom-file">
                                <input id="archivo_pdf" type="file" name="archivo_pdf" class="custom-file-input" accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.bmp,.svg,.doc,.docx,.xls,.xlsx,.txt,.zip" required>
                                <label class="custom-file-label" for="archivo_pdf">Elegir archivo...</label>
                            </div>
                        </div>
                        <small class="form-text text-muted">PDF, imágenes, Word, Excel, TXT o ZIP. Tamaño máximo: 25 MB.</small>
                    </div>
                    <div class="form-group">
                        <label for="observaciones">Observaciones</label>
                        <textarea id="observaciones" name="observaciones" class="form-control" rows="3">{{ old('observaciones') }}</textarea>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary btn-block">Subir documento</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-gray">
                <h3 class="card-title">Documentos disponibles</h3>
            </div>
            <div class="card-body">
                <table id="tablaDocumentos" class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Paciente</th>
                            <th>Documento</th>
                            <th>Tipo</th>
                            <th>Fecha</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($estudios as $estudio)
                        <tr>
                            <td>{{ $estudio->appointment->name ?? 'Desconocido' }}</td>
                            <td>{{ $estudio->nombre_estudio }}</td>
                            <td>{{ strtoupper($estudio->archivo_extension ?: pathinfo($estudio->archivo_pdf, PATHINFO_EXTENSION) ?: 'archivo') }}</td>
                            <td>{{ optional($estudio->created_at)->format('d/m/Y H:i') }}</td>
                            <td>
                                <a href="{{ route('estudios.descargar', $estudio) }}" class="btn btn-sm btn-info">
                                    <i class="fas fa-download"></i> Descargar
                                </a>
                            </td>
                        </tr>
                        @endforeach

                        @foreach($clinicalNotes as $note)
                        <tr>
                            <td>{{ $note->appointment->name ?? 'Desconocido' }}</td>
                            <td>{{ $note->title ?: 'Nota clínica de Scribe' }}</td>
                            <td><span class="badge badge-primary">NOTA CLÍNICA</span></td>
                            <td>{{ optional($note->confirmed_at ?: $note->created_at)->format('d/m/Y H:i') }}</td>
                            <td class="text-nowrap">
                                @foreach(['txt' => 'TXT', 'docx' => 'DOCX', 'pdf' => 'PDF'] as $format => $label)
                                    @if(filled($note->{$format . '_path'}))
                                        <a href="{{ route('ai.scribe.download', [$note, $format]) }}" class="btn btn-sm btn-info mb-1">
                                            <i class="fas fa-download"></i> {{ $label }}
                                        </a>
                                    @endif
                                @endforeach
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>

                @if($estudios->isEmpty() && $clinicalNotes->isEmpty())
                    <p class="text-muted mb-0">Todavía no hay documentos disponibles.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
$(function () {
    $('#tablaDocumentos').DataTable({
        language: {
            url: "{{ asset('vendor/datatables/i18n/es-ES.json') }}"
        }
    });

    $('.custom-file-input').on('change', function () {
        const fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').addClass('selected').html(fileName || 'Elegir archivo...');
    });
});
</script>
@stop
