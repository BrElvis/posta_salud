<?php

namespace App\Policies;

use App\Models\Cita;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CitaPolicy
{
    public function view(User $user, Cita $cita): Response
    {
        return $this->permitirSiEsSuya($user, $cita);
    }

    public function cambiarEstado(User $user, Cita $cita): Response
    {
        return $this->permitirSiEsSuya($user, $cita);
    }

    private function permitirSiEsSuya(User $user, Cita $cita): Response
    {
        if ($user->tieneRol('administrador', 'recepcion')) {
            return Response::allow();
        }

        $esSuya = $user->tieneRol('personal_medico')
            && (int) $user->personalMedico?->id === (int) $cita->personal_medico_id;

        return $esSuya
            ? Response::allow()
            : Response::deny('Esta cita no pertenece a tu agenda.');
    }
}