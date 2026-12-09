@extends('layouts.app')
 
@section('titulo', 'Programar cita')
 
@section('contenido')
    <h1>Programar cita</h1>
    <p>Cada cita dura {{ \App\Models\Cita::DURACION_MINUTOS }} minutos.</p>
 
    <form method="POST" action="{{ route('citas.store') }}" novalidate>
        @csrf
        @include('citas._form')
        <div class="acciones">
            <button type="submit">Programar</button>
            <a href="{{ route('citas.index') }}">Cancelar</a>
        </div>
    </form>
@endsection