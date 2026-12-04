@extends('adminlte::page')

@section('title', 'Panel')

@section('content_header')
    <h1>Turnos</h1>
    @if (session('success'))
        <div class="alert alert-success alert-dismissable mt-2">
            <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
            <strong>{{ session('success') }}</strong>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif
@stop

@section('content')


    <div class="container-fluid px-0">
        <div class="row">
            <div class="col-sm-12">
                <div id="calendar"></div>
            </div>
        </div>
    </div>

    <!-- Appointment Modal -->
    <form id="appointmentStatusForm" method="POST" action="{{ route('dashboard.update.status') }}"
        onsubmit="return confirm('¿Estás seguro de que deseas actualizar el estado del turno?')">

        @csrf
        <input type="hidden" name="appointment_id" id="modalAppointmentId">

        <div class="modal fade" id="appointmentModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Detalles de la cita</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="modal-body">
                        <p><strong>Cliente:</strong> <span id="modalAppointmentName">No disponible</span></p>
                        <p><strong>Servicio:</strong> <span id="modalService">No disponible</span></p>
                        <p><strong>Correo electrónico:</strong> <span id="modalEmail">No disponible</span></p>
                        <p><strong>Teléfono:</strong> <span id="modalPhone">No disponible</span></p>
                        <p><strong>Personal:</strong> <span id="modalStaff">No disponible</span></p>
                        <p><strong>Fecha y hora:</strong> <span id="modalStartTime">No disponible</span></p>
                        <p id="modalOvertimeRow" style="display:none;"><span class="badge" style="background-color:#8e44ad;color:#fff;">Sobreturno</span></p>
                        {{-- <p><strong>End:</strong> <span id="modalEndTime">No disponible</span></p> --}}
                        <p><strong>Cantidad:</strong> <span id="modalAmount">No disponible</span></p>
                        <p><strong>Notas:</strong> <span id="modalNotes">No disponible</span></p>
                        <p><strong>Estado actual:</strong> <span id="modalStatusBadge">No disponible</span></p>

                        <div class="form-group">
                            <label><strong>Cambiar estado:</strong></label>
                            <select name="status" class="form-control" id="modalStatusSelect">
                                <option value="Pending payment">Pendiente de pago</option>
                                <option value="Processing">En proceso</option>
                                <option value="Confirmed">Confirmado</option>
                                <option value="Cancelled">Cancelado</option>
                                <option value="Completed">Completado</option>
                                <option value="On Hold">En espera</option>
                                <option value="No Show">No mostrar</option>
                            </select>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="submit" class="btn btn-danger">Actualizar estado</button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

@stop

@section('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@3.10.2/dist/fullcalendar.min.css" />
    <style>
        #calendar {
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .fc-toolbar h2 {
            font-size: 1.2em;
        }

        /* DAILY VIEW OPTIMIZATIONS */
        .fc-agendaDay-view .fc-time-grid-container {
            height: auto !important;
        }

        .fc-agendaDay-view .fc-event {
            margin: 1px 2px;
            border-radius: 3px;
        }

        .fc-agendaDay-view .fc-event.short-event {
            height: 30px;
            font-size: 0.85em;
            padding: 2px;
        }

        .fc-agendaDay-view .fc-event .fc-content {
            white-space: normal;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .fc-agendaDay-view .fc-time {
            width: 50px !important;
        }

        .fc-agendaDay-view .fc-time-grid {
            min-height: 600px !important;
        }

        .fc-agendaDay-view .fc-event.fc-short-event {
            height: 35px;
            font-size: 0.85em;
        }

        .fc-agendaDay-view .fc-time {
            width: 70px !important;
            padding: 0 10px;
        }

        .fc-agendaDay-view .fc-axis {
            width: 70px !important;
        }

        .fc-agendaDay-view .fc-content-skeleton {
            padding-bottom: 5px;
        }

        .fc-agendaDay-view .fc-slats tr {
            height: 40px;
        }

        .fc-event {
            opacity: 0.9;
            transition: opacity 0.2s;
        }

        .fc-event:hover {
            opacity: 1;
            z-index: 1000 !important;
        }
    </style>
@stop

@section('js')

    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.1/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.1/locale/es.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@3.10.2/dist/fullcalendar.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/3.10.2/locale/es.js"></script>    

    <script>
        $(document).ready(function() {
            // Initialize toasts first
            // $('.toast').toast({
            //     delay: 5000
            // });

            // Initialize calendar
            $('#calendar').fullCalendar({
                header: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'month,agendaDay'
                },
                defaultView: 'month',
                editable: false,
                slotDuration: '00:30:00',
                minTime: '06:00:00',
                maxTime: '22:00:00',
                events: @json($appointments ?? []),
                eventRender: function(event, element) {
                    element.tooltip({
                        title: event.description || 'Sin descripción',
                        placement: 'top',
                        trigger: 'hover',
                        container: 'body'
                    });
                },
                eventClick: function(calEvent, jsEvent, view) {
    // Populate modal with event data
    $('#modalAppointmentId').val(calEvent.id);
    $('#modalAppointmentName').text(calEvent.name || calEvent.title.split(' - ')[0] || 'N/A');
    $('#modalService').text(calEvent.service_title || calEvent.title.split(' - ')[1] || 'N/A');
    $('#modalEmail').text(calEvent.email || 'N/A');
    $('#modalPhone').text(calEvent.phone || 'N/A');
    $('#modalStaff').text(calEvent.staff || 'N/A');
    $('#modalAmount').text(calEvent.amount || 'N/A');
    $('#modalNotes').text(calEvent.description || calEvent.notes || 'N/A');
    $('#modalStartTime').text(moment(calEvent.start).format('MMMM D, YYYY h:mm A'));
    $('#modalEndTime').text(calEvent.end ? moment(calEvent.end).format('MMMM D, YYYY h:mm A') : 'N/A');
    $('#modalOvertimeRow').toggle(!!calEvent.is_overtime);

    // Get the status from the calendar event
    var status = calEvent.status || 'Pending payment';
    $('#modalStatusSelect').val(status);

    // Set status badge
    var statusColors = {
        'Pending payment': '#f39c12',
        'Processing': '#3498db',
        'Confirmed': '#2ecc71',
        'Cancelled': '#ff0000',
        'Completed': '#008000',
        'On Hold': '#95a5a6',
        'No Show': '#e67e22',
    };

    var badgeColor = statusColors[status] || '#7f8c8d';
    $('#modalStatusBadge').html(
        `<span class="badge px-2 py-1" style="background-color: ${badgeColor}; color: white;">${status}</span>`
    );

    $('#appointmentModal').modal('show');
}
            });

            // Single form submission handler



        });
    </script>

    <script>
        $(document).ready(function() {
            $(".alert").delay(2000).slideUp(300);
        });
    </script>


@stop
