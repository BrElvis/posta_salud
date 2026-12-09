<?php
 
namespace App\Http\Controllers;
 
use App\Models\Cita;
use App\Models\PersonalMedico;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
 
class AgendaController extends Controller
{
    public function index(Request $request)
{
        $request->validate([
            'fecha'  => ['nullable', 'date_format:Y-m-d'],
            'medico' => ['nullable', 'integer'],
        ]);
 
        $usuario = $request->user();
        $esMedico = $usuario->tieneRol('personal_medico');
        $dia = $request->filled('fecha')
            ? Carbon::parse($request->input('fecha'))
            : today();
 
        $medicos = PersonalMedico::activos()->orderBy('apellidos')->get();
        $medico = $esMedico
            ? $usuario->personalMedico
            : ($medicos->firstWhere('id', $request->integer('medico'))
                ?? $medicos->first());
 
        abort_if(! $medico, 403,
            'Tu cuenta no está vinculada a una ficha de personal médico. Pide al administrador que la vincule.');
 
        $citas = Cita::query()
            ->where('personal_medico_id', $medico->id)
            ->delDia($dia)
            ->where('estado', '!=', 'cancelada')
            ->with('paciente')
            ->get()
            ->keyBy(fn ($cita) => $cita->fecha_hora->format('H:i'));
 
        return view('agenda.index', [
            'dia'       => $dia,
            'anterior'  => $dia->copy()->subDay(),
            'siguiente' => $dia->copy()->addDay(),
            'medico'    => $medico,
            'medicos'   => $medicos,
            'esMedico'  => $esMedico,
            'turnos'    => Cita::turnos(),
            'citas'     => $citas,
        ]);
    }
}