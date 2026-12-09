<?php

namespace App\Http\Requests;

use App\Models\Cita;
use Carbon\Carbon;
use Illuminate\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CitaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('fecha') && $this->filled('hora')) {
            $this->merge([
                'fecha_hora' => $this->input('fecha') . ' ' . $this->input('hora'),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'paciente_id'        => ['required', 'exists:pacientes,id'],
            'personal_medico_id' => [
                'required',
                Rule::exists('personal_medico', 'id')->where('activo', true)
            ],
            'fecha'      => ['required', 'date_format:Y-m-d'],
            'hora'       => ['required', Rule::in(Cita::turnos())],
            'fecha_hora' => ['sometimes', 'date', 'after:now'],
            'motivo'     => ['required', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'paciente_id.required'        => 'Selecciona un paciente.',
            'paciente_id.exists'          => 'El paciente seleccionado no existe.',
            'personal_medico_id.required' => 'Selecciona un profesional.',
            'personal_medico_id.exists'   => 'El profesional no existe o está inactivo y no puede recibir citas.',
            'fecha.required'              => 'Elige la fecha de la cita.',
            'fecha.date_format'           => 'La fecha no tiene un formato válido.',
            'hora.required'               => 'Elige la hora de la cita.',
            'hora.in'                     => 'Selecciona una hora de la lista (08:00 a 11:30, cada 30 minutos).',
            'fecha_hora.date'             => 'La fecha y hora no son válidas.',
            'fecha_hora.after'            => 'La cita debe programarse en una fecha y hora futura.',
            'motivo.required'             => 'Escribe el motivo de la consulta.',
            'motivo.max'                  => 'El motivo no puede pasar de 200 caracteres.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;      // primero deben pasar las reglas básicas
            }

            $inicio = Carbon::parse($this->input('fecha_hora'));
            $fin    = $inicio->copy()->addMinutes(Cita::DURACION_MINUTOS);
            $actual = $this->route('cita');    // null al programar, la cita al editar

            $hayCruce = fn(string $campo, $valor) => Cita::query()
                ->where($campo, $valor)
                ->queSeCruzan($inicio, $fin)
                ->when($actual, fn($q) => $q->whereKeyNot($actual->getKey()))
                ->exists();

            if ($hayCruce('personal_medico_id', $this->input('personal_medico_id'))) {
                $validator->errors()->add(
                    'personal_medico_id',
                    'El profesional ya tiene una cita que se cruza con ese horario.'
                );
            }

            if ($hayCruce('paciente_id', $this->input('paciente_id'))) {
                $validator->errors()->add(
                    'paciente_id',
                    'El paciente ya tiene una cita que se cruza con ese horario.'
                );
            }
        });
    }
}