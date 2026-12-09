<label>Paciente
    <select name="paciente_id" @error('paciente_id') aria-invalid="true" @enderror>
        <option value="">Selecciona…</option>
        @foreach ($pacientes as $p)
        <option value="{{ $p->id }}"
            @selected(old('paciente_id', $cita->paciente_id) == $p->id)>
            {{ $p->apellidos }}, {{ $p->nombres }} · {{ $p->dni }}
        </option>
        @endforeach
    </select>
    @error('paciente_id') <small>{{ $message }}</small> @enderror
</label>

<label>Profesional
    <select name="personal_medico_id"
        @error('personal_medico_id') aria-invalid="true" @enderror>
        <option value="">Selecciona…</option>
        @foreach ($medicos as $m)
        <option value="{{ $m->id }}"
            @selected(old('personal_medico_id', $cita->personal_medico_id) == $m->id)>
            {{ $m->apellidos }}, {{ $m->nombres }} · {{ $m->especialidad }}
        </option>
        @endforeach
    </select>
    @error('personal_medico_id') <small>{{ $message }}</small> @enderror
</label>

<div class="grid">
    <label>Fecha
        <input type="date" name="fecha" value="{{ old('fecha', $fecha) }}"
            @error('fecha') aria-invalid="true" @enderror>
        @error('fecha') <small>{{ $message }}</small> @enderror
    </label>
    <label>Hora
        <select name="hora" @error('hora') aria-invalid="true" @enderror>
            <option value="">Selecciona…</option>
            @foreach ($turnos as $t)
            <option value="{{ $t }}" @selected(old('hora', $hora)===$t)>
                {{ $t }}
            </option>
            @endforeach
        </select>
        @error('hora') <small>{{ $message }}</small> @enderror
        @error('fecha_hora') <small>{{ $message }}</small> @enderror
    </label>
</div>
<label>Motivo de la consulta
    <input name="motivo" maxlength="200" value="{{ old('motivo', $cita->motivo) }}"
        @error('motivo') aria-invalid="true" @enderror>
    @error('motivo') <small>{{ $message }}</small> @enderror
</label>