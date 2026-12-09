<?php
 
namespace App\Http\Requests;
 
use App\Models\Cita;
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
            'personal_medico_id' => ['required',
                Rule::exists('personal_medico', 'id')->where('activo', true)],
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
}