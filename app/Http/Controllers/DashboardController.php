<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Setting;
use Carbon\Carbon;
use App\Events\StatusUpdated;

class DashboardController extends Controller
{
    public function index()
    {
        $setting = Setting::firstOrFail();
        $user = auth()->user();

        // Start with base query
        $query = Appointment::query()->with(['employee.user', 'service', 'user']);

        // Superadmin y secretarias ven todos los turnos; empleado conserva su alcance propio.
        if (!$user->hasAnyRole(['superadmin', 'secretarias'])) {
            $query->where(function($q) use ($user) {
                if ($user->employee) {
                    $q->where('employee_id', $user->employee->id);
                }
                $q->orWhere('user_id', $user->id);
            });
        }

        // Lista visible en el selector de la agenda. Los empleados solo
        // pueden seleccionar su propio perfil; administradores y secretarias
        // pueden filtrar entre todos los profesionales activos.
        $employeesQuery = Employee::with('user')
            ->whereHas('user', function ($query) {
                $query->where('status', 1);
            });

        if (!$user->hasAnyRole(['superadmin', 'secretarias'])) {
            $employeesQuery->where('id', optional($user->employee)->id ?? 0);
        }

        $employees = $employeesQuery->get()
            ->sortBy(fn ($employee) => mb_strtolower($employee->user->name ?? ''))
            ->values()
            ->map(function ($employee) {
                $color = $this->getEmployeeColor($employee->id);

                return [
                    'id' => $employee->id,
                    'name' => $employee->user->name ?? 'Sin nombre',
                    'color' => $color,
                    'text_color' => $this->getContrastColor($color),
                ];
            });

        // Format the appointments with proper date handling
        $appointments = $query->get()->map(function ($appointment) {
            try {
                // Parse booking date
                $bookingDate = Carbon::parse($appointment->booking_date);

                // Parse start and end times
                if (str_contains($appointment->booking_time ?? '', '-')) {
                    [$startTime, $endTime] = array_map('trim', explode('-', $appointment->booking_time, 2));
                } else {
                    $startTime = trim($appointment->booking_time ?? '');
                    $start = Carbon::createFromFormat('h:i A', $startTime) ?: Carbon::createFromFormat('H:i', $startTime);
                    if (! $start) {
                        throw new \Exception("Invalid time format");
                    }
                    $endTime = $start->copy()->addMinutes((int) ($appointment->employee->slot_duration ?? 30))->format('h:i A');
                    $startTime = $start->format('h:i A');
                }

                // Create proper datetime objects
                $startDateTime = Carbon::createFromFormat('h:i A', $startTime)
                    ->setDate($bookingDate->year, $bookingDate->month, $bookingDate->day);

                $endDateTime = Carbon::createFromFormat('h:i A', $endTime)
                    ->setDate($bookingDate->year, $bookingDate->month, $bookingDate->day);

                // Handle overnight appointments (if end time is next day)
                if ($endDateTime->lt($startDateTime)) {
                    $endDateTime->addDay();
                }

                return [
                    'id' => $appointment->id, // Add appointment ID
                    'title' => sprintf('%s%s - %s',
                        $appointment->name,
                        $appointment->is_overtime ? ' · Sobreturno' : '',
                        $appointment->service->title ?? 'Service'
                    ),
                    'start' => $startDateTime->toIso8601String(),
                    'end' => $endDateTime->toIso8601String(),
                    'description' => $appointment->notes,
                    'email' => $appointment->email,
                    'phone' => $appointment->phone,
                    'amount' => $appointment->amount,
                    'status' => $appointment->status,
                    'staff' => $appointment->employee->user->name ?? 'Unassigned',
                    'employee_id' => $appointment->employee_id,
                    'employee_color' => $this->getEmployeeColor($appointment->employee_id),
                    'employee_text_color' => $this->getContrastColor($this->getEmployeeColor($appointment->employee_id)),
                    'color' => $appointment->is_overtime ? '#8e44ad' : $this->getStatusColor($appointment->status),
                    'is_overtime' => (bool) $appointment->is_overtime,
                    'service_title' => $appointment->service->title ?? 'Service', // Add service title
                    'name' => $appointment->name, // Add client name
                    'notes' => $appointment->notes, // Add notes
                ];
            } catch (\Exception $e) {
                \Log::error("Format error for appointment {$appointment->id}: {$e->getMessage()}");
                return null;
            }
        })->filter();

        return view('backend.dashboard.index', compact('appointments', 'employees'));
    }

    /**
     * Color estable por profesional: no requiere migraciones y no cambia
     * cuando se vuelve a abrir la agenda.
     */
    private function getEmployeeColor($employeeId): string
    {
        $palette = [
            '#007bff', '#218838', '#c82333', '#563d7c', '#c45c00',
            '#117a8b', '#b21f5b', '#138a72', '#4f0bb7', '#a85b00',
        ];

        $employeeId = max(1, (int) $employeeId);

        return $palette[$employeeId - 1]
            ?? sprintf('hsl(%d, 70%%, 42%%)', ($employeeId * 137) % 360);
    }

    private function getContrastColor(string $color): string
    {
        if (!preg_match('/^#?([a-f0-9]{6})$/i', $color, $matches)) {
            return '#ffffff';
        }

        [$red, $green, $blue] = [
            hexdec(substr($matches[1], 0, 2)),
            hexdec(substr($matches[1], 2, 2)),
            hexdec(substr($matches[1], 4, 2)),
        ];

        $luminance = (0.299 * $red + 0.587 * $green + 0.114 * $blue) / 255;

        return $luminance > 0.58 ? '#212529' : '#ffffff';
    }

    // Helper function to get color based on status
    private function getStatusColor($status)
    {
        $colors = [
            'Pending payment' => '#f39c12',
            'Processing' => '#3498db',
            'Confirmed' => '#2ecc71',
            'Cancelled' => '#ff0000',
            'Completed' => '#008000',
            'On Hold' => '#95a5a6',
            'Rescheduled' => '#f1c40f',
            'No Show' => '#e67e22',
        ];

        return $colors[$status] ?? '#7f8c8d';
    }


    // In AppointmentController.php
    public function updateStatus(Request $request)
    {
        $request->validate([
            'appointment_id' => 'required|exists:appointments,id',
            'status' => 'required|in:Pending payment,Processing,Confirmed,Cancelled,Completed,On Hold,No Show'
        ]);

        $appointment = Appointment::findOrFail($request->appointment_id);
        $appointment->status = $request->status;
        $appointment->save();

        event(new StatusUpdated($appointment));

        return back()->with('success', 'El estado se actualizó correctamente.');
    }
}
