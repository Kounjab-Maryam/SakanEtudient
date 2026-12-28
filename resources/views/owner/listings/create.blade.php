{{-- resources/views/owner/listings/create.blade.php --}}
@extends('layouts.app')

@section('title', 'Publier une annonce')

@section('content')
    <a href="{{ route('owner.listings.index') }}" class="back">← Mes annonces</a>

    <h1 class="section-title" style="margin-top:1rem">Publier une annonce</h1>
    <p class="muted" style="margin-top:.5rem">
        Votre annonce sera visible par les étudiants après validation par un administrateur.
    </p>

    <section class="panel" style="margin-top:1.5rem">
        @include('owner.listings._form', [
            'action' => route('owner.listings.store'), {{-- C'est corrigé ici --}}
            'method' => 'POST',
            'listing' => null,
            'submit' => 'Publier l\'annonce',
        ])
    </section>
@endsection
