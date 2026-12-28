@extends('layouts.app')

@section('title', $listing->title)

@section('content')
    <a href="{{ route('listings.index') }}" class="back">← Retour aux logements</a>

    @if (session('status'))
        <p class="alert">{{ session('status') }}</p>
    @endif

    <div class="split" style="margin-top:1.25rem">
        <section class="panel">

            {{-- AJOUT DE LA GALERIE PHOTO --}}
            @if(isset($images) && $images->count() > 0)
                <div class="listing-gallery" style="margin-bottom: 1.5rem; display: flex; flex-direction: column; gap: 10px;">
                    {{-- Image principale en grand --}}
                    <img src="{{ asset('storage/' . $images->first()->image_path) }}" alt="{{ $listing->title }}" style="width: 100%; max-height: 450px; object-fit: cover; border-radius: 12px;">

                    {{-- Miniatures pour les autres images (s'il y en a) --}}
                    @if($images->count() > 1)
                        <div style="display: flex; gap: 10px; overflow-x: auto; padding-bottom: 5px;">
                            @foreach($images->skip(1) as $img)
                                <img src="{{ asset('storage/' . $img->image_path) }}" alt="Photo" style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px; cursor: pointer;">
                            @endforeach
                        </div>
                    @endif
                </div>
            @else
                <div style="width: 100%; height: 300px; background: #e2e8f0; display: flex; align-items: center; justify-content: center; border-radius: 12px; margin-bottom: 1.5rem; color: #64748b;">
                    Aucune photo disponible pour cette annonce.
                </div>
            @endif
            {{-- FIN DE LA GALERIE --}}

            <span class="tag tag-soft">{{ ucfirst($listing->type) }}</span>
            <h1 class="detail-title">{{ $listing->title }}</h1>
            <p class="muted">{{ $listing->address ?: $listing->neighborhood . ', ' . $listing->city }}</p>

            <p class="detail-price">
                {{ number_format($listing->price, 0, ',', ' ') }} MAD <span class="muted">/ mois</span>
            </p>

            <dl class="facts">
                @if ($listing->establishment_name)
                    <div><dt>Établissement proche</dt><dd>{{ $listing->establishment_name }}</dd></div>
                @endif
                <div><dt>Ville</dt><dd>{{ $listing->city }}</dd></div>
                <div><dt>Quartier</dt><dd>{{ $listing->neighborhood }}</dd></div>
                @if ($listing->surface)<div><dt>Surface</dt><dd>{{ $listing->surface }} m²</dd></div>@endif
                @if ($listing->rooms)<div><dt>Pièces</dt><dd>{{ $listing->rooms }}</dd></div>@endif
                <div><dt>Disponibilité</dt><dd>{{ $listing->is_available ? 'Disponible' : 'Indisponible' }}</dd></div>
            </dl>

            @if ($listing->description)
                <h2 class="panel-title" style="margin-top:2rem">Description</h2>
                <p>{{ $listing->description }}</p>
            @endif

            {{-- AVIS DES ÉTUDIANTS --}}
            @include('partials.reviews-section', ['listingId' => $listing->id])
        </section>

        <aside class="panel">
            <h2 class="panel-title">Contacter le propriétaire</h2>
            <p><strong>{{ $listing->owner_name }}</strong></p>

            <div class="contact">
                @if ($whatsapp)
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn">Écrire sur WhatsApp</a>
                @endif

                @auth
                    @if ((int) auth()->id() !== (int) $listing->user_id)
                        <form method="POST" action="{{ route('conversations.store') }}">
                            @csrf
                            <input type="hidden" name="listing_id" value="{{ $listing->id }}">
                            <button type="submit" class="btn btn-block">Envoyer un message</button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('favorites.toggle', $listing->id) }}">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-block">
                            {{ $isFavorite ? 'Retirer des favoris' : 'Ajouter aux favoris' }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost">Connectez-vous pour contacter ou enregistrer</a>
                @endauth

                @if (! $whatsapp)
                    <p class="muted">Le propriétaire n'a pas renseigné de numéro WhatsApp.</p>
                @endif
            </div>

            @auth
                @if ((int) auth()->id() !== (int) $listing->user_id)
                    @if (auth()->user()->role === 'student')
                        @include('partials.appointment-form', ['listingId' => $listing->id, 'listingLabel' => $listing->title, 'embedded' => true])
                    @endif
                @endif
            @endauth

            <p class="muted" style="margin-top:1.5rem">
                Conseil : ne payez jamais avant d'avoir visité le logement.
            </p>
        </aside>
    </div>
@endsection
