@extends('adminlte::page')

@section('title', 'Panel')
@section('plugins.Select2', true)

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
        <div class="card mb-3 agenda-filter-card">
            <div class="card-body py-3">
                <div class="row align-items-center">
                    <div class="col-md-3 col-lg-2">
                        <label for="dashboard-employee-filter" class="mb-md-0 font-weight-bold">
                            <i class="fas fa-user-md mr-1"></i> Médico
                        </label>
                    </div>
                    <div class="col-md-6 col-lg-5">
                        <select id="dashboard-employee-filter" class="form-control">
                            <option value="">Todos los médicos</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee['id'] }}"
                                    data-color="{{ $employee['color'] }}"
                                    data-text-color="{{ $employee['text_color'] }}">
                                    {{ $employee['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>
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

        .agenda-filter-card {
            border: 0;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.08);
        }

        .agenda-filter-card .select2-container {
            width: 100% !important;
        }

        .agenda-filter-card .select2-selection--single {
            height: 38px;
            border: 1px solid #ced4da;
            border-radius: 0.25rem;
            padding: 5px 8px;
        }

        .agenda-filter-card .select2-selection__arrow {
            height: 36px;
        }

        .agenda-filter-card .select2-selection--single,
        .agenda-filter-card .select2-selection__rendered,
        .agenda-filter-card .select2-selection__arrow {
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }

        .agenda-filter-card .select2-results__option .employee-option-color {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 7px;
            vertical-align: middle;
        }

        .fc-event .fc-time {
            display: inline-block;
            border-radius: 3px;
            padding: 1px 4px;
            margin-right: 3px;
            font-weight: 700;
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

            const allAppointments = @json($appointments ?? []);
            const employeeFilterKey = 'dashboard.selectedEmployee';
            const employeeIds = @json(collect($employees)->pluck('id')->values());
            const savedEmployee = localStorage.getItem(employeeFilterKey);
            const selectedEmployee = savedEmployee && employeeIds.includes(Number(savedEmployee))
                ? String(savedEmployee)
                : '';

            function applyEmployeeFilterColor() {
                const select = $('#dashboard-employee-filter');
                const selectedOption = select.find('option:selected');
                const selection = select.next('.select2-container').find('.select2-selection--single');
                const rendered = selection.find('.select2-selection__rendered');
                const arrow = selection.find('.select2-selection__arrow');
                const color = selectedOption.attr('data-color');
                const textColor = selectedOption.attr('data-text-color') || '#212529';

                if (color) {
                    selection.css({
                        'background-color': color,
                        'border-color': color
                    });
                    rendered.css('color', textColor);
                    arrow.css('border-top-color', textColor);
                } else {
                    selection.css({
                        'background-color': '#ffffff',
                        'border-color': '#ced4da'
                    });
                    rendered.css('color', '#495057');
                    arrow.css('border-top-color', '#888888');
                }
            }

            $('#dashboard-employee-filter').select2({
                width: '100%',
                minimumResultsForSearch: 0,
                templateResult: function(option) {
                    if (!option.id) {
                        return option.text;
                    }

                    const color = $(option.element).attr('data-color');
                    return $('<span>').append(
                        $('<span>', {
                            class: 'employee-option-color',
                            css: {'background-color': color}
                        }),
                        document.createTextNode(option.text.trim())
                    );
                },
                language: {
                    noResults: function() {
                        return 'No se encontraron médicos';
                    },
                    searching: function() {
                        return 'Buscando...';
                    }
                }
            }).val(selectedEmployee).trigger('change');
            applyEmployeeFilterColor();

            function filteredAppointments() {
                const employeeId = $('#dashboard-employee-filter').val();

                return employeeId
                    ? allAppointments.filter(function(appointment) {
                        return String(appointment.employee_id) === String(employeeId);
                    })
                    : allAppointments;
            }

            function refreshCalendarEvents() {
                $('#calendar').fullCalendar('removeEvents');
                $('#calendar').fullCalendar('addEventSource', filteredAppointments());
            }

            $('#dashboard-employee-filter').on('change', function() {
                const employeeId = $(this).val() || '';
                localStorage.setItem(employeeFilterKey, employeeId);
                applyEmployeeFilterColor();
                refreshCalendarEvents();
            });

            // Initialize calendar
            $('#calendar').fullCalendar({
                header: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'month,agendaWeek,agendaDay'
                },
                defaultView: 'month',
                editable: false,
                slotDuration: '00:30:00',
                minTime: '06:00:00',
                maxTime: '22:00:00',
                events: filteredAppointments(),
                eventRender: function(event, element) {
                    // El color del evento sigue representando su estado. El
                    // color del profesional se aplica únicamente a la hora.
                    const timeElement = element.find('.fc-time');
                    if (timeElement.length && event.employee_color) {
                        timeElement.css({
                            'background-color': event.employee_color,
                            'color': event.employee_text_color || '#ffffff'
                        });
                    }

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
