{{-- resources/views/owner/listings/edit.blade.php --}}
@extends('layouts.app')

@section('title', 'Modifier l\'annonce')

@section('content')
    <a href="{{ route('owner.listings.index') }}" class="back">← Mes annonces</a>

    <h1 class="section-title" style="margin-top:1rem">Modifier l'annonce</h1>

    <section class="panel" style="margin-top:1.5rem">
        @include('owner.listings._form', [
            'action' => route('owner.listings.update', $listing->id),
            'method' => 'PUT',
            'listing' => $listing,
            'submit' => 'Enregistrer les modifications',
        ])
    </section>
@endsection
