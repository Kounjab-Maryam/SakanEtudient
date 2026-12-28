{{-- resources/views/catalog/index.blade.php --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logements étudiants – SakanEtudiant</title>
    <meta name="description" content="Chambres, studios et appartements pour étudiants au Maroc. Filtrez par ville, établissement, type et budget.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/home.css') }}">

    <style>
        .lg-head { padding: 40px 0 8px; }
        .lg-head h1 { margin: 0 0 10px; font-size: clamp(32px, 4.5vw, 52px); line-height: 1.05; color: #1e3a2f; letter-spacing: -.02em; }
        .lg-head p { margin: 0; color: #5c7468; font-size: 18px; }

        /* Filtres */
        .lg-filters { margin: 26px 0 14px; padding: 22px; background: #fff; border: 1px solid #e6ece8; border-radius: 28px; box-shadow: 0 10px 30px rgba(30,58,47,.06); }
        .lg-grid { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 14px; }
        .lg-f { display: flex; flex-direction: column; gap: 6px; min-width: 0; }
        .lg-f label { font-size: 13px; font-weight: 600; color: #3d5448; }
        .lg-f input, .lg-f select { width: 100%; box-sizing: border-box; padding: 13px 16px; border: 1px solid #d5e0da; border-radius: 16px; font: inherit; font-size: 15px; background: #fff; color: #1e3a2f; }
        .lg-f input:focus, .lg-f select:focus { outline: 2px solid #3f7f65; outline-offset: 1px; }
        .c4 { grid-column: span 4; } .c3 { grid-column: span 3; } .c2 { grid-column: span 2; }
        .lg-actions { display: flex; gap: 10px; align-items: flex-end; grid-column: span 3; }
        .lg-actions .btn { flex: 1; text-align: center; }
        .lg-reset { padding: 13px 18px; border-radius: 999px; background: #eaf0ec; color: #1e3a2f; text-decoration: none; font-weight: 600; font-size: 14px; white-space: nowrap; }

        /* Résultats */
        .lg-bar { display: flex; justify-content: space-between; align-items: center; gap: 14px; flex-wrap: wrap; margin: 22px 0 14px; }
        .lg-count { font-size: 20px; font-weight: 700; color: #1e3a2f; }
        .lg-sort { display: flex; align-items: center; gap: 8px; font-size: 14px; color: #5c7468; }
        .lg-sort select { padding: 10px 14px; border: 1px solid #d5e0da; border-radius: 14px; font: inherit; background: #fff; }
        .lg-note { margin: 0 0 18px; padding: 14px 20px; border-radius: 18px; background: #fff8e8; border: 1px solid #f0dba6; color: #5b4310; font-size: 15px; }
        .lg-note a { color: #1e3a2f; font-weight: 700; }
        .lg-chips { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
        .lg-chip { display: inline-flex; gap: 8px; align-items: center; padding: 7px 8px 7px 14px; border-radius: 999px; background: #eef6f1; color: #1e3a2f; font-size: 14px; text-decoration: none; }
        .lg-chip b { width: 20px; height: 20px; display: grid; place-items: center; border-radius: 50%; background: #fff; font-size: 13px; line-height: 1; }

        .lg-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 22px; }
        .lg-card { position: relative; display: flex; flex-direction: column; background: #fff; border: 1px solid #e6ece8; border-radius: 28px; overflow: hidden; transition: transform .15s, box-shadow .15s; }
        .lg-card:hover { transform: translateY(-4px); box-shadow: 0 16px 36px rgba(30,58,47,.12); }
        .lg-photo { position: relative; display: block; aspect-ratio: 4 / 3; background: linear-gradient(135deg, #3f7f65, #1e3a2f); overflow: hidden; }
        .lg-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .lg-noimg { position: absolute; inset: 0; display: grid; place-items: center; color: rgba(255,255,255,.75); font-size: 15px; }
        .lg-tag { position: absolute; top: 14px; left: 14px; padding: 6px 14px; border-radius: 999px; background: rgba(255,255,255,.94); color: #1e3a2f; font-size: 13px; font-weight: 700; }
        .lg-ok { position: absolute; bottom: 14px; left: 14px; padding: 5px 12px; border-radius: 999px; background: #a8e0c9; color: #1e3a2f; font-size: 12px; font-weight: 700; }
        .lg-heart { position: absolute; top: 12px; right: 12px; margin: 0; }
        .lg-heart button, .lg-heart a { width: 40px; height: 40px; display: grid; place-items: center; border: 0; border-radius: 50%; background: rgba(255,255,255,.95); cursor: pointer; color: #1e3a2f; text-decoration: none; }
        .lg-heart svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }
        .lg-heart.is-on svg { fill: #d9534f; stroke: #d9534f; }

        .lg-body { padding: 20px 22px 24px; display: flex; flex-direction: column; gap: 9px; flex: 1; }
        .lg-body h3 { margin: 0; font-size: 20px; line-height: 1.25; }
        .lg-body h3 a { color: #1e3a2f; text-decoration: none; }
        .lg-body h3 a:hover { text-decoration: underline; }
        .lg-where { color: #5c7468; font-size: 15px; }
        .lg-meta { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .lg-pill { padding: 5px 12px; border-radius: 999px; background: #eef6f1; color: #1e3a2f; font-size: 13px; }
        .lg-rate { color: #e8a33d; font-weight: 700; font-size: 14px; }
        .lg-rate small { color: #6b8176; font-weight: 500; }
        .lg-price { margin-top: auto; padding-top: 6px; font-size: 24px; font-weight: 800; color: #1e3a2f; }
        .lg-price small { font-size: 14px; font-weight: 500; color: #5c7468; }

        .lg-empty { padding: 56px 24px; text-align: center; background: #fff; border: 1px solid #e6ece8; border-radius: 28px; color: #5c7468; }
        .lg-empty h3 { margin: 0 0 8px; color: #1e3a2f; font-size: 22px; }
        .lg-pages { margin: 28px 0 0; }

        /* Villes */
        .lg-cities { margin-top: 70px; }
        .lg-cities h2 { margin: 0 0 6px; font-size: clamp(26px, 3.2vw, 38px); color: #1e3a2f; letter-spacing: -.02em; }
        .lg-cities > p { margin: 0 0 22px; color: #5c7468; }
        .lg-city-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 14px; }
        .lg-city { display: block; padding: 18px 22px; background: #fff; border: 1px solid #e6ece8; border-radius: 22px; text-decoration: none; color: #1e3a2f; transition: transform .15s, border-color .15s; }
        .lg-city:hover { transform: translateY(-2px); border-color: #3f7f65; }
        .lg-city.is-active { background: #1e3a2f; color: #fff; }
        .lg-city strong { display: block; font-size: 18px; margin-bottom: 6px; }
        .lg-city span { display: block; font-size: 14px; color: #6b8176; }
        .lg-city.is-active span { color: #cfe3d9; }
        .lg-city em { display: block; margin-top: 4px; font-style: normal; font-weight: 700; font-size: 14px; color: #3f7f65; }
        .lg-city.is-active em { color: #a8e0c9; }
        .lg-more { margin-top: 16px; }
        .lg-more summary { cursor: pointer; font-weight: 700; color: #1e3a2f; padding: 10px 0; }

        @media (max-width: 1000px) { .c4, .c3, .c2, .lg-actions { grid-column: span 6; } }
        @media (max-width: 600px)  { .c4, .c3, .c2, .lg-actions { grid-column: span 12; } }
    </style>
</head>
<body>

    {{-- ===== NAVBAR ===== --}}
    <div class="container">
        <header class="nav">
            <a href="{{ url('/') }}" class="brand" aria-label="SakanEtudiant, accueil">
                <span class="brand-mark">SE</span>
                SakanEtudiant
            </a>

            <nav class="nav-links" aria-label="Navigation principale">
                <a href="{{ url('/') }}">Accueil</a>
                <a href="{{ url('/logements') }}">Logements</a>
                <a href="{{ url('/') }}#espaces">Espaces</a>
                <a href="{{ url('/') }}#avantages">À propos</a>
            </nav>

            <div class="nav-actions">
                @if (Route::has('login'))
                    @auth
                        <a href="{{ url('/dashboard') }}" class="btn">Mon espace</a>
                    @else
                        <a href="{{ route('login') }}" class="link-quiet">Connexion</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="btn">S'inscrire</a>
                        @endif
                    @endauth
                @endif
            </div>
        </header>
    </div>

    <main class="container">
        <div class="lg-head">
            <h1>Trouvez votre logement étudiant</h1>
            <p>Chambres, studios et appartements validés par notre équipe, proposés directement par les propriétaires.</p>
        </div>

        {{-- ===== FILTRES ===== --}}
        <form class="lg-filters" method="GET" action="{{ route('listings.index') }}" role="search">
            <div class="lg-grid">
                <div class="lg-f c4">
                    <label for="q">Titre, quartier ou adresse</label>
                    <input id="q" type="text" name="q" value="{{ $filters['q'] }}" placeholder="Ex : Daoudiate, près de la fac…">
                </div>

                <div class="lg-f c3">
                    <label for="city">Ville</label>
                    <select id="city" name="city">
                        <option value="">Toutes les villes</option>
                        @foreach ($cities as $c)
                            <option value="{{ $c['name'] }}" @selected($filters['city'] === $c['name'])>{{ $c['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg-f c3">
                    <label for="establishment">Établissement</label>
                    <select id="establishment" name="establishment">
                        <option value="">Tous les établissements</option>
                    </select>
                </div>

                <div class="lg-f c2">
                    <label for="type">Type</label>
                    <select id="type" name="type">
                        <option value="">Tous</option>
                        @foreach ($types as $t)
                            <option value="{{ $t }}" @selected($filters['type'] === $t)>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg-f c2">
                    <label for="min_price">Budget min (MAD)</label>
                    <input id="min_price" type="number" name="min_price" min="0" step="50" value="{{ $filters['min_price'] }}" placeholder="0">
                </div>

                <div class="lg-f c2">
                    <label for="max_price">Budget max (MAD)</label>
                    <input id="max_price" type="number" name="max_price" min="0" step="50" value="{{ $filters['max_price'] }}" placeholder="2000">
                </div>

                <div class="lg-f c3">
                    <label for="sort">Trier par</label>
                    <select id="sort" name="sort">
                        @foreach ($sorts as $key => $label)
                            <option value="{{ $key }}" @selected($filters['sort'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg-actions">
                    <button type="submit" class="btn">Filtrer</button>
                    <a class="lg-reset" href="{{ route('listings.index') }}">Réinitialiser</a>
                </div>
            </div>
        </form>

        {{-- ===== RÉSULTATS ===== --}}
        @php
            $chips = [];
            if ($filters['q'] !== '')             $chips['q'] = '« ' . $filters['q'] . ' »';
            if ($filters['city'] !== '')          $chips['city'] = $filters['city'];
            if ($filters['establishment'] !== '') $chips['establishment'] = optional($establishments->firstWhere('id', (int) $filters['establishment']))->name ?? 'Établissement';
            if ($filters['type'] !== '')          $chips['type'] = ucfirst($filters['type']);
            if ($filters['min_price'] !== null)   $chips['min_price'] = 'Dès ' . number_format($filters['min_price'], 0, ',', ' ') . ' MAD';
            if ($filters['max_price'] !== null)   $chips['max_price'] = 'Jusqu\'à ' . number_format($filters['max_price'], 0, ',', ' ') . ' MAD';
        @endphp

        <div class="lg-bar">
            <div class="lg-count">{{ $listings->total() }} {{ $listings->total() > 1 ? 'logements trouvés' : 'logement trouvé' }}</div>
        </div>

        @guest
            <div class="lg-note">
                🔒 Connectez-vous pour consulter le détail d'une annonce et contacter le propriétaire.
                <a href="{{ route('login') }}">Connexion</a>
                @if (Route::has('register')) · <a href="{{ route('register') }}">Créer un compte</a> @endif
            </div>
        @endguest

        @if ($chips)
            <div class="lg-chips">
                @foreach ($chips as $key => $label)
                    <a class="lg-chip" href="{{ route('listings.index', request()->except([$key, 'page'])) }}" title="Retirer ce filtre">{{ $label }} <b>×</b></a>
                @endforeach
            </div>
        @endif

        @if ($listings->isEmpty())
            <div class="lg-empty">
                <h3>Aucun logement ne correspond à votre recherche</h3>
                <p>Essayez d'élargir votre budget ou de retirer un filtre.</p>
                <a class="btn" href="{{ route('listings.index') }}">Voir tous les logements</a>
            </div>
        @else
            <div class="lg-cards">
                @foreach ($listings as $l)
                    @php
                        $img   = optional($images->get($l->id))->first();
                        $path  = $img->image_path ?? null;
                        $url   = $path ? (str_starts_with($path, 'http') ? $path : asset('storage/' . ltrim($path, '/'))) : null;
                        $where = collect([$l->neighborhood ?? null, $l->city ?? null])->filter()->implode(', ');
                        $rate  = $ratings->get($l->id);
                        $isFav = in_array($l->id, $favorites);
                        $show  = route('listings.show', $l->id);
                    @endphp

                    <article class="lg-card">
                        <a class="lg-photo" href="{{ $show }}" aria-label="{{ $l->title }}">
                            @if ($url)
                                <img src="{{ $url }}" alt="{{ $l->title }}" loading="lazy">
                            @else
                                <span class="lg-noimg">Photo à venir</span>
                            @endif
                            @if (! empty($l->type)) <span class="lg-tag">{{ ucfirst($l->type) }}</span> @endif
                            @if (in_array($l->user_id, $verified)) <span class="lg-ok">✔ Propriétaire vérifié</span> @endif
                        </a>

                        @if (! auth()->check() || auth()->user()->role === 'student')
                            @php $heart = '<svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 017-2.6A4 4 0 0119 10c0 5.6-7 10-7 10z"/></svg>'; @endphp
                            @auth
                                <form class="lg-heart {{ $isFav ? 'is-on' : '' }}" method="POST" action="{{ route('favorites.toggle', $l->id) }}">
                                    @csrf
                                    <button type="submit" aria-label="{{ $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' }}">{!! $heart !!}</button>
                                </form>
                            @else
                                <div class="lg-heart"><a href="{{ route('login') }}" aria-label="Connectez-vous pour enregistrer">{!! $heart !!}</a></div>
                            @endauth
                        @endif

                        <div class="lg-body">
                            <h3><a href="{{ $show }}">{{ $l->title }}</a></h3>
                            @if ($where) <div class="lg-where">{{ $where }}</div> @endif
                            @if (! empty($l->establishment_name)) <div class="lg-where">Près de : {{ $l->establishment_name }}</div> @endif

                            <div class="lg-meta">
                                @if (! empty($l->surface)) <span class="lg-pill">{{ $l->surface }} m²</span> @endif
                                @if (! empty($l->rooms)) <span class="lg-pill">{{ $l->rooms }} {{ $l->rooms > 1 ? 'pièces' : 'pièce' }}</span> @endif
                                @if ($rate) <span class="lg-rate">★ {{ number_format($rate->a, 1) }} <small>({{ $rate->n }})</small></span> @endif
                            </div>

                            <div class="lg-price">{{ number_format((float) $l->price, 0, ',', ' ') }} MAD <small>/ mois</small></div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="lg-pages">
                {{ $listings->links('vendor.pagination.catalog') }}
            </div>
        @endif

        {{-- ===== PARCOURIR PAR VILLE ===== --}}
        <section class="lg-cities" id="villes">
            <h2>Parcourir par ville</h2>
            <p>Choisissez une ville pour voir ses établissements et ses logements disponibles.</p>

            @php $firstCities = $cities->take(12); $otherCities = $cities->slice(12); @endphp

            <div class="lg-city-grid">
                @foreach ($firstCities as $c)
                    <a class="lg-city {{ $filters['city'] === $c['name'] ? 'is-active' : '' }}" href="{{ route('listings.index', ['city' => $c['name']]) }}">
                        <strong>{{ $c['name'] }}</strong>
                        <span>{{ $c['establishments'] }} {{ $c['establishments'] > 1 ? 'établissements' : 'établissement' }}</span>
                        <em>{{ $c['listings'] }} {{ $c['listings'] > 1 ? 'annonces' : 'annonce' }}</em>
                    </a>
                @endforeach
            </div>

            @if ($otherCities->isNotEmpty())
                <details class="lg-more">
                    <summary>Voir les {{ $otherCities->count() }} autres villes</summary>
                    <div class="lg-city-grid" style="margin-top:12px">
                        @foreach ($otherCities as $c)
                            <a class="lg-city {{ $filters['city'] === $c['name'] ? 'is-active' : '' }}" href="{{ route('listings.index', ['city' => $c['name']]) }}">
                                <strong>{{ $c['name'] }}</strong>
                                <span>{{ $c['establishments'] }} {{ $c['establishments'] > 1 ? 'établissements' : 'établissement' }}</span>
                                <em>{{ $c['listings'] }} {{ $c['listings'] > 1 ? 'annonces' : 'annonce' }}</em>
                            </a>
                        @endforeach
                    </div>
                </details>
            @endif
        </section>
    </main>

    {{-- ===== FOOTER ===== --}}
    <footer style="margin-top:70px">
        <div class="container footer-row">
            <span>© {{ date('Y') }} SakanEtudiant. Le logement étudiant au Maroc.</span>
            <nav class="footer-links" aria-label="Pied de page">
                <a href="{{ url('/logements') }}">Logements</a>
                <a href="{{ url('/') }}#espaces">Espaces</a>
                <a href="{{ url('/') }}#avantages">À propos</a>
            </nav>
        </div>
    </footer>

    <script>
        // L'établissement dépend de la ville choisie
        const EST = @json($establishments->map(fn ($e) => ['id' => $e->id, 'name' => $e->name, 'city' => $e->city ?? null])->values());
        const selectedEst = @json($filters['establishment']);
        const citySel = document.getElementById('city');
        const estSel = document.getElementById('establishment');

        function fillEstablishments() {
            const city = citySel.value;
            const keep = estSel.value || selectedEst;
            estSel.innerHTML = '<option value="">Tous les établissements</option>';
            EST.filter(e => !city || e.city === city).forEach(e => {
                const o = document.createElement('option');
                o.value = e.id;
                o.textContent = e.name;
                if (String(e.id) === String(keep)) o.selected = true;
                estSel.appendChild(o);
            });
        }

        citySel.addEventListener('change', () => { estSel.value = ''; fillEstablishments(); });
        document.getElementById('sort').addEventListener('change', e => e.target.form.submit());
        fillEstablishments();
    </script>
</body>
</html>
