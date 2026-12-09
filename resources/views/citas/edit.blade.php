@extends('layouts.app')
 
@section('titulo', 'Editar cita')
 
@section('contenido')
    <h1>Editar cita</h1>
    <form method="POST" action="{{ route('citas.update', $cita) }}" novalidate>
        @csrf
        @method('PUT')
        @include('citas._form')
        <div class="acciones">
            <button type="submit">Actualizar</button>
            <a href="{{ route('citas.show', $cita) }}">Cancelar</a>
        </div>
    </form>
@endsection