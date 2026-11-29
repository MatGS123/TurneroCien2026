<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicalNote;
use App\Models\Employee;
use App\Models\Estudio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EstudioController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->hasRole('empleado')) {
            $employee = Employee::where('user_id', $user->id)->first();
            $employeeId = $employee?->id;

            $estudios = Estudio::with('appointment')
                ->whereHas('appointment', fn ($query) => $query->where('employee_id', $employeeId))
                ->latest()
                ->get();

            $clinicalNotes = ClinicalNote::with('appointment')
                ->where('status', 'confirmed')
                ->where('user_id', $user->id)
                ->where('employee_id', $employeeId)
                ->latest()
                ->get();

            $appointments = Appointment::where('employee_id', $employeeId)->latest()->get();
        } else {
            // Se conserva el comportamiento actual para superadmin: todos los estudios.
            $estudios = Estudio::with('appointment')->latest()->get();

            // La política de ClinicalNote limita las notas al profesional que las generó.
            $clinicalNotes = ClinicalNote::with('appointment')
                ->where('status', 'confirmed')
                ->where('user_id', $user->id)
                ->latest()
                ->get();

            $appointments = Appointment::latest()->get();
        }

        return view('backend.estudios.index', compact('estudios', 'clinicalNotes', 'appointments'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'appointment_id' => ['required', 'integer', 'exists:appointments,id'],
            'nombre_estudio' => ['required', 'string', 'max:255'],
            'archivo_pdf' => [
                'required',
                'file',
                'max:25600',
                'mimes:pdf,jpg,jpeg,png,gif,webp,bmp,svg,doc,docx,xls,xlsx,txt,zip',
            ],
            'observaciones' => ['nullable', 'string', 'max:10000'],
        ]);

        $user = auth()->user();
        $appointment = Appointment::findOrFail($validated['appointment_id']);

        if ($user->hasRole('empleado')) {
            $employee = Employee::where('user_id', $user->id)->first();

            if (!$employee || (int) $appointment->employee_id !== (int) $employee->id) {
                abort(403, 'No podés subir documentos de pacientes que no son tuyos.');
            }
        }

        $file = $request->file('archivo_pdf');
        $path = $file->store('documentos', 'local');

        Estudio::create([
            'appointment_id' => $appointment->id,
            'nombre_estudio' => $validated['nombre_estudio'],
            'archivo_pdf' => $path,
            'archivo_original' => Str::limit($file->getClientOriginalName(), 255, ''),
            'archivo_mime' => $file->getMimeType(),
            'archivo_extension' => strtolower($file->getClientOriginalExtension()),
            'archivo_disk' => 'local',
            'observaciones' => $validated['observaciones'] ?? null,
        ]);

        return redirect()->back()->with('success', 'Documento subido exitosamente.');
    }

    public function descargar(Estudio $estudio)
    {
        $this->authorizeStudyAccess($estudio);

        $diskName = $estudio->archivo_disk ?: 'public';
        $disk = Storage::disk($diskName);
        abort_unless($disk->exists($estudio->archivo_pdf), 404);

        $extension = $estudio->archivo_extension
            ?: pathinfo($estudio->archivo_original ?: $estudio->archivo_pdf, PATHINFO_EXTENSION);
        $filename = Str::slug($estudio->nombre_estudio ?: 'documento') . ($extension ? '.' . $extension : '');

        return $disk->download($estudio->archivo_pdf, $filename);
    }

    private function authorizeStudyAccess(Estudio $estudio): void
    {
        $user = auth()->user();

        if (!$user->hasRole('empleado')) {
            return;
        }

        $employee = Employee::where('user_id', $user->id)->first();
        abort_unless(
            $employee && $estudio->appointment && (int) $estudio->appointment->employee_id === (int) $employee->id,
            403,
            'No tenés permiso para descargar este documento.'
        );
    }
}
