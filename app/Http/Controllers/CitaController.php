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
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCitaRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Cita $cita)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Cita $cita)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCitaRequest $request, Cita $cita)
    {
        //
    }
}
