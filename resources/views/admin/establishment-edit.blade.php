{{-- resources/views/admin/establishment-edit.blade.php --}}
@extends('layouts.app')

@section('title', 'Modifier l\'établissement')

@section('content')
    <a href="{{ route('admin.establishments.index') }}" class="back">← Établissements</a>

    <h1 class="section-title" style="margin-top:1rem">Modifier l'établissement</h1>

    <section class="panel" style="margin-top:1.5rem">
        <form method="POST" action="{{ route('admin.establishments.update', $establishment->id) }}" class="form-grid">
            @csrf
            @method('PUT')

            <label class="field field-full">Nom
                <input type="text" name="name" maxlength="150" value="{{ old('name', $establishment->name) }}" required>
                @error('name') <span class="error">{{ $message }}</span> @enderror
            </label>

            <label class="field">Ville
                <input type="text" name="city" maxlength="100" value="{{ old('city', $establishment->city) }}" required>
                @error('city') <span class="error">{{ $message }}</span> @enderror
            </label>

            <label class="field">Type
                <select name="type" required>
                    @foreach (['École', 'Faculté'] as $t)
                        <option value="{{ $t }}" @selected(old('type', $establishment->type) === $t)>{{ $t }}</option>
                    @endforeach
                </select>
                @error('type') <span class="error">{{ $message }}</span> @enderror
            </label>

            <label class="field field-full">Adresse
                <input type="text" name="address" maxlength="255" value="{{ old('address', $establishment->address) }}">
            </label>

            <button type="submit" class="btn field-full">Enregistrer</button>
        </form>
    </section>
@endsection
