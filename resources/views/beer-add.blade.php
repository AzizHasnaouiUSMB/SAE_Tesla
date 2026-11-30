@extends('layouts.app')

@section('title', 'Ajouter une bière')

@section('content')
    <form method="post" action="{{ url('/beer/save') }}">
        @csrf

        <div>
            <label for="name">Nom de la bière</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required>
        </div>

        <div>
            <label for="degree">Degré d'alcool (%)</label>
            <input type="number" step="0.1" id="degree" name="degree" value="{{ old('degree') }}" required>
        </div>
        <button type="submit">Enregistrer</button>
    </form>
@endsection