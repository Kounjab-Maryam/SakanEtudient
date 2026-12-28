{{-- resources/views/admin/establishments.blade.php --}}
@extends('layouts.app')

@section('title', 'Établissements')

@section('content')
    <h1 class="section-title" style="margin-top:0">Établissements</h1>

    @if (session('status')) <p class="alert">{{ session('status') }}</p> @endif
    @if (session('error')) <p class="alert alert-error">{{ session('error') }}</p> @endif

    {{-- Ajouter --}}
    <details class="panel" style="margin-top:1.25rem" @if ($errors->any()) open @endif>
        <summary class="panel-title" style="cursor:pointer;margin-bottom:0">Ajouter un établissement</summary>

        <form method="POST" action="{{ route('admin.establishments.store') }}" class="form-grid" style="margin-top:1.25rem">
            @csrf

            <label class="field field-full">Nom
                <input type="text" name="name" maxlength="150" value="{{ old('name') }}" required>
                @error('name') <span class="error">{{ $message }}</span> @enderror
            </label>

            <label class="field">Ville
                <input type="text" name="city" maxlength="100" value="{{ old('city') }}" list="cities-list" required>
                <datalist id="cities-list">
                    @foreach ($cities as $c) <option value="{{ $c }}"> @endforeach
                </datalist>
                @error('city') <span class="error">{{ $message }}</span> @enderror
            </label>

            <label class="field">Type
                <select name="type" required>
                    <option value="École" @selected(old('type') === 'École')>École</option>
                    <option value="Faculté" @selected(old('type') === 'Faculté')>Faculté</option>
                </select>
                @error('type') <span class="error">{{ $message }}</span> @enderror
            </label>

            <label class="field field-full">Adresse (facultatif)
                <input type="text" name="address" maxlength="255" value="{{ old('address') }}">
            </label>

            <button type="submit" class="btn field-full">Ajouter</button>
        </form>
    </details>

    {{-- Filtres --}}
    <form method="GET" action="{{ route('admin.establishments.index') }}" class="filters">
        <input type="text" name="q" value="{{ $q }}" placeholder="Nom de l'établissement">

        <select name="city">
            <option value="">Toutes les villes</option>
            @foreach ($cities as $c)
                <option value="{{ $c }}" @selected($city === $c)>{{ $c }}</option>
            @endforeach
        </select>

        <button type="submit" class="btn">Filtrer</button>

        @if ($q !== '' || $city)
            <a href="{{ route('admin.establishments.index') }}" class="btn btn-ghost">Réinitialiser</a>
        @endif
    </form>

    <p class="results-count"><strong>{{ $establishments->total() }}</strong> établissement{{ $establishments->total() > 1 ? 's' : '' }}</p>

    <section class="panel">
        @forelse ($establishments as $e)
            <article class="row">
                <div class="row-main">
                    <h3>{{ $e->name }}</h3>
                    <p>{{ $e->city }} · {{ $e->type }} · {{ $e->listings_count }} annonce{{ $e->listings_count > 1 ? 's' : '' }}</p>

                    <div class="row-actions">
                        <a href="{{ route('admin.establishments.edit', $e->id) }}" class="btn btn-ghost btn-sm">Modifier</a>

                        <form method="POST" action="{{ route('admin.establishments.destroy', $e->id) }}"
                              onsubmit="return confirm('Supprimer cet établissement ?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="link-danger">Supprimer</button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <p class="empty">Aucun établissement trouvé.</p>
        @endforelse
    </section>

    {{ $establishments->links('vendor.pagination.sakan') }}
@endsection
