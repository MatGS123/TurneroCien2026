<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Events\BookingCreated;
use App\Events\StatusUpdated;
use Spatie\OpeningHours\OpeningHours;


class AppointmentController extends Controller
{

    public function index()
    {
        $appointments = Appointment::latest()->get();
        // dd($appointments); // for debugging only
        return view('backend.appointment.index', compact('appointments'));
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'employee_id' => 'required|exists:employees,id',
            'service_id' => 'required|exists:services,id',
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'required|string|max:20',
            'obra_social' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'amount' => 'nullable|numeric',
            'booking_date' => 'required|date',
            'booking_time' => 'required|string|max:40',
            'sobreturno' => 'nullable|boolean',
            'status' => 'required|in:Completed,No Show,Cancelled',
        ]);

        $isOvertime = (bool) ($validated['sobreturno'] ?? false);
        unset($validated['sobreturno']);

        // Los servicios sin precio se reservan sin cargo.
        $validated['amount'] = $validated['amount'] ?? 0;

        if ($isOvertime) {
            $employee = Employee::with('holidays')->findOrFail($validated['employee_id']);
            [$start, $end] = $this->validateOvertimeTime(
                $employee,
                $validated['booking_date'],
                $validated['booking_time']
            );
            $validated['booking_time'] = $start->format('g:i A').' - '.$end->format('g:i A');
        }

        $validated['is_overtime'] = $isOvertime;

            // Set user_id if not provided but user is authenticated
        // if (auth()->check() && !$request->has('user_id')) {
        //     $validated['user_id'] = auth()->id();
        // }

        $isPrivilegedRole = auth()->check()
            && auth()->user()->hasAnyRole(['superadmin', 'secretarias', 'empleado']);

            // If admin/moderator/employee is booking, user_id should be null
        if ($isPrivilegedRole) {
            $validated['user_id'] = null;
        } elseif (auth()->check() && !$request->has('user_id')) {
            // Otherwise, assign user_id to the authenticated user
            $validated['user_id'] = auth()->id();
        }


        // Generate unique booking ID
        $validated['booking_id'] = 'BK-' . strtoupper(uniqid());


        $appointment = Appointment::create($validated);

        event(new BookingCreated($appointment));

        return response()->json([
            'success' => true,
            'message' => '¡Reservaste el turno correctamente!',
            'booking_id' => $appointment->booking_id,
            'appointment' => $appointment
        ]);
    }

    /**
     * Valida que un sobreturno esté dentro de una franja de atención.
     * Deliberadamente no consulta citas existentes: el sobreturno puede pisar otro turno.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function validateOvertimeTime(Employee $employee, string $date, string $time): array
    {
        $bookingDate = Carbon::parse($date);
        $ranges = $employee->days ?? [];
        $formatTimeRange = function (string $timeRange): string {
            if (str_contains($timeRange, 'AM') || str_contains($timeRange, 'PM')) {
                $timeRange = str_replace([' AM', ' PM', ' '], '', $timeRange);
            }
            $times = explode('-', $timeRange);
            return implode('-', array_map(function ($time) {
                $parts = explode(':', trim($time));
                return str_pad($parts[0], 2, '0', STR_PAD_LEFT).':'.$parts[1];
            }, $times));
        };
        $exceptions = $employee->holidays->mapWithKeys(function ($holiday) use ($formatTimeRange) {
            $hours = !empty($holiday->hours)
                ? collect($holiday->hours)->map($formatTimeRange)->toArray()
                : [];
            return [$holiday->date => $hours];
        })->toArray();

        $openingHours = OpeningHours::create(array_merge($ranges, ['exceptions' => $exceptions]));
        $dayRanges = $openingHours->forDate($bookingDate);
        if ($dayRanges->isEmpty()) {
            abort(422, 'El profesional no atiende ese día.');
        }

        $parts = preg_split('/\s*-\s*/', trim($time));
        $startText = trim((string) ($parts[0] ?? ''));
        try {
            $start = Carbon::createFromFormat('H:i', $startText, config('app.timezone'));
        } catch (\Throwable) {
            abort(422, 'Ingresá una hora válida para el sobreturno.');
        }

        if (! $start || $start->format('H:i') !== $startText) {
            abort(422, 'Ingresá una hora válida para el sobreturno.');
        }

        $end = $start->copy()->addMinutes((int) $employee->slot_duration);
        foreach ($dayRanges as $range) {
            $rangeStart = Carbon::createFromFormat('H:i', $range->start()->format('H:i'), config('app.timezone'));
            $rangeEnd = Carbon::createFromFormat('H:i', $range->end()->format('H:i'), config('app.timezone'));
            if ($start->greaterThanOrEqualTo($rangeStart) && $end->lessThanOrEqualTo($rangeEnd)) {
                return [$start, $end];
            }
        }

        abort(422, 'La hora del sobreturno debe estar dentro del horario de atención y permitir la duración completa del servicio.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Appointment $appointment)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Appointment $appointment)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Appointment $appointment)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Appointment $appointment)
    {
        //
    }

    public function updateStatus(Request $request)
    {
        $request->validate([
            'appointment_id' => 'required|exists:appointments,id',
            'status' => 'required|in:Completed,No Show,Cancelled',
        ]);

        $appointment = Appointment::findOrFail($request->appointment_id);
        $appointment->status = $request->status;
        $appointment->save();

        event(new StatusUpdated($appointment));

        return redirect()->back()->with('success', 'El estado de la cita se actualizó correctamente.');
    }

}
