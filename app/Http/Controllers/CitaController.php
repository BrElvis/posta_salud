<?php

namespace App\Http\Controllers;

use App\Http\Requests\CitaRequest;
use App\Http\Requests\StoreCitaRequest;
use App\Http\Requests\UpdateCitaRequest;
use App\Models\Cita;
use App\Models\Paciente;
use App\Models\PersonalMedico;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CitaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $request->validate([
            'fecha'  => ['nullable', 'date_format:Y-m-d'],
            'estado' => ['nullable', Rule::in(Cita::ESTADOS)],
            'medico' => ['nullable', 'integer'],
        ], [
            'fecha.date_format' => 'La fecha del filtro no es válida.',
            'estado.in'         => 'El estado del filtro no es válido.',
        ]);

        $citas = Cita::query()
            ->visiblesPara($request->user())
            ->with(['paciente', 'personalMedico'])
            ->when(
                $request->filled('fecha'),
                fn($q) => $q->delDia(Carbon::parse($request->input('fecha')))
            )
            ->when(
                $request->filled('estado'),
                fn($q) => $q->where('estado', $request->input('estado'))
            )
            ->when(
                $request->filled('medico'),
                fn($q) => $q->where('personal_medico_id', $request->input('medico'))
            )
            ->when($request->filled('buscar'), function ($q) use ($request) {
                $buscar = trim($request->input('buscar'));
                $q->whereHas('paciente', function ($p) use ($buscar) {
                    $p->where(function ($p) use ($buscar) {
                        $p->where('apellidos', 'ilike', "%$buscar%")
                            ->orWhere('dni', 'like', "$buscar%");
                    });
                });
            })
            ->orderByDesc('fecha_hora')
            ->paginate(15)
            ->withQueryString();

        return view('citas.index', [
            'citas'   => $citas,
            'medicos' => PersonalMedico::orderBy('apellidos')->get(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $cita = new Cita([
            'paciente_id'        => $request->query('paciente'),
            'personal_medico_id' => $request->query('medico'),
        ]);

        return view('citas.create', $this->datosFormulario(
            $cita,
            $request->query('fecha'),
            $request->query('hora')
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCitaRequest $request)
    {
        $cita = Cita::create($this->datosDe($request) + ['estado' => 'pendiente']);

        return redirect()->route('citas.show', $cita)
            ->with('ok', 'Cita programada para el '
                . $cita->fecha_hora->format('d/m/Y H:i') . '.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Cita $cita)
    {
        Gate::authorize('view', $cita);

        $cita->load(['paciente', 'personalMedico', 'atencion']);

        return view('citas.show', compact('cita'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Cita $cita)
    {
        if (! $cita->esEditable()) {
            return $this->rechazarEdicion($cita);
        }

        return view('citas.edit', $this->datosFormulario(
            $cita,
            $cita->fecha_hora->toDateString(),
            $cita->fecha_hora->format('H:i')
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCitaRequest $request, Cita $cita)
    {
        if (! $cita->esEditable()) {
            return $this->rechazarEdicion($cita);
        }

        $cita->update($this->datosDe($request));

        return redirect()->route('citas.show', $cita)
            ->with('ok', 'Cita actualizada correctamente.');
    }

    private function datosFormulario(Cita $cita, ?string $fecha, ?string $hora): array
    {
        return [
            'cita'      => $cita,
            'pacientes' => Paciente::orderBy('apellidos')->orderBy('nombres')->get(),
            'medicos'   => PersonalMedico::activos()->orderBy('apellidos')->get(),
            'turnos'    => Cita::turnos(),
            'fecha'     => $fecha,
            'hora'      => $hora,
        ];
    }

    private function datosDe(CitaRequest $request): array
    {
        $datos  = $request->validated();
        $inicio = Carbon::parse($datos['fecha_hora']);

        return [
            'paciente_id'        => $datos['paciente_id'],
            'personal_medico_id' => $datos['personal_medico_id'],
            'fecha_hora'         => $inicio,
            'fecha_hora_fin'     => $inicio->copy()->addMinutes(Cita::DURACION_MINUTOS),
            'motivo'             => $datos['motivo'],
        ];
    }

    public function cambiarEstado(Request $request, Cita $cita)
    {
        Gate::authorize('cambiarEstado', $cita);

        $nuevo = $request->validate([
            'estado' => ['required', Rule::in(Cita::ESTADOS)],
        ], [
            'estado.required' => 'Indica el nuevo estado.',
            'estado.in'       => 'El estado indicado no es válido.',
        ])['estado'];

        if (! in_array($nuevo, $cita->transicionesPermitidas(), true)) {
            return back()->with(
                'error',
                "No se puede pasar de «{$cita->estado}» a «{$nuevo}»."
            );
        }

        $cita->update(['estado' => $nuevo]);

        return back()->with('ok', "La cita ahora está {$nuevo}.");
    }

    private function rechazarEdicion(Cita $cita)
    {
        return redirect()->route('citas.show', $cita)->with(
            'error',
            'Una cita atendida o cancelada ya no se puede editar.'
        );
    }
}