{{-- resources/views/layouts/partials/sidebar-nav.blade.php  (fichier autonome : admin + propriétaire + étudiant) --}}
@php
    $role = auth()->user()->role ?? 'student';
    $ownerPendingRes = 0;
    if ($role === 'owner') {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('reservations')) {
                $ownerPendingRes = \Illuminate\Support\Facades\DB::table('reservations')
                    ->join('listings', 'listings.id', '=', 'reservations.listing_id')
                    ->where('listings.user_id', auth()->id())
                    ->where('reservations.status', 'pending')
                    ->count();
            }
        } catch (\Throwable $e) {}
    }
    $ownerUnansweredReviews = 0;
    if ($role === 'owner') {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('reviews')) {
                $ownerUnansweredReviews = \Illuminate\Support\Facades\DB::table('reviews')
                    ->join('listings', 'listings.id', '=', 'reviews.listing_id')
                    ->where('listings.user_id', auth()->id())
                    ->whereNull('reviews.owner_reply')
                    ->count();
            }
        } catch (\Throwable $e) {}
    }
    $ownerPendingVisits = 0;
    if ($role === 'owner') {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('visit_appointments')) {
                $ownerPendingVisits = \Illuminate\Support\Facades\DB::table('visit_appointments')
                    ->join('listings', 'listings.id', '=', 'visit_appointments.listing_id')
                    ->where('listings.user_id', auth()->id())
                    ->where('visit_appointments.status', 'pending')
                    ->count();
            }
        } catch (\Throwable $e) {}
    }
    $studentNewVisits = 0;
    if ($role === 'student') {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('visit_appointments')
                && \Illuminate\Support\Facades\Schema::hasColumn('visit_appointments', 'student_seen_at')) {
                $studentNewVisits = \Illuminate\Support\Facades\DB::table('visit_appointments')
                    ->where('student_id', auth()->id())
                    ->whereIn('status', ['accepted', 'rejected'])
                    ->whereNull('student_seen_at')
                    ->count();
            }
        } catch (\Throwable $e) {}
    }
    $ownerUnread = $role === 'owner' ? \App\Support\OwnerNotifications::unreadCount(auth()->id()) : 0;

    // Compteur sécurisé pour les pastilles (admin)
    $count = function (string $table, string $col, string $val) {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable($table)
                || ! \Illuminate\Support\Facades\Schema::hasColumn($table, $col)) return 0;
            return \Illuminate\Support\Facades\DB::table($table)->where($col, $val)->count();
        } catch (\Throwable $e) { return 0; }
    };

    $icons = [
        'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'home'     => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'heart'    => '<path d="M12 20s-7-4.4-7-10a4 4 0 017-2.6A4 4 0 0119 10c0 5.6-7 10-7 10z"/>',
        'chat'     => '<path d="M4 5h16v11H9l-5 4z"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.6 3.2-5.5 6.5-5.5s5.9 1.9 6.5 5.5"/><path d="M16 4.6a3.5 3.5 0 010 6.8"/><path d="M18 14.8c1.9.7 3.1 2.4 3.5 5.2"/>',
        'book'     => '<path d="M4 5a2 2 0 012-2h13v16H6a2 2 0 00-2 2z"/><path d="M4 19V5"/>',
        'wallet'   => '<rect x="3" y="6" width="18" height="14" rx="2"/><path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1"/>',
        'bell'     => '<path d="M6 16V11a6 6 0 1112 0v5l1.5 2h-15z"/><path d="M10 21h4"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c.8-4 4-6 8-6s7.2 2 8 6"/>',
        'help'     => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 114 2c-.8.6-1.5 1-1.5 2"/><path d="M12 17h.01"/>',
        'plus'     => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
        'list'     => '<path d="M8 6h12M8 12h12M8 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'inbox'    => '<path d="M3 13l3-8h12l3 8v6H3z"/><path d="M3 13h5l1 3h6l1-3h5"/>',
        'chart'    => '<path d="M4 20V4"/><path d="M4 20h16"/><path d="M8 16v-5"/><path d="M12 16V8"/><path d="M16 16v-3"/>',
        'star'     => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
        'money'    => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9v.01M18 15v.01"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'school'   => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11.5V16c0 1.2 2.7 3 6 3s6-1.8 6-3v-4.5"/>',
        'flag'     => '<path d="M5 21V4"/><path d="M5 4h12l-2 4 2 4H5"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'pin'      => '<path d="M12 21s-7-6.2-7-11a7 7 0 0114 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'doc'      => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/><path d="M9 12h6M9 16h6"/>',
        'cog'      => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1L7 17M17 7l2.1-2.1"/>',
    ];

    // [libellé, routes possibles, icône, motif "actif", pastille]
    $menus = [
        'admin' => [
            ['Tableau de bord',          ['dashboard'],                                          'grid',   'dashboard',            0],
            ['Gestion des annonces',     ['admin.listings.index'],                               'home',   'admin.listings.*',     $count('listings', 'status', 'pending')],
            ['Gestion des utilisateurs', ['admin.users.index'],                                  'users',  'admin.users.*',        0],
            ['Vérifications',            ['admin.verifications.index'],                          'shield', 'admin.verifications.*',  $count('owner_verifications', 'status', 'pending')],
            ['Établissements',           ['admin.establishments.index'],                         'school', 'admin.establishments.*', 0],
            ['Gestion des colocations', ['admin.colocations.index'],                         'users',  'admin.colocations.*',  0],
            ['Suivi des visites',       ['admin.visits.index'],                              'calendar', 'admin.visits.*',      $count('visit_appointments', 'status', 'pending')],
            ['Signalements',             ['admin.reports.index'],                                'flag',   'admin.reports.*',      $count('reports', 'status', 'open')],
            ['Messages et réclamations', ['admin.tickets.index'],                                'mail',   'admin.tickets.*',      $count('support_tickets', 'status', 'open')],
            ['Statistiques et rapports', ['admin.stats'],                                        'chart',  'admin.stats',          0],
            ['Notifications',            ['admin.notifications'],                                'bell',   'admin.notifications',  0],
            ['Historique des activités', ['admin.activity'],                                     'clock',  'admin.activity',       0],
            ['Paramètres',               ['admin.settings'],                                     'cog',    'admin.settings*',      0],
        ],
        'owner' => [
            ['Mon espace',          ['dashboard'],                                   'grid',  'dashboard',              0],
            ['Publier une annonce', ['owner.listings.create', 'listings.create'],    'plus',  'owner.listings.create',  0],
            ['Mes annonces',        ['owner.listings.index'],                        'list',  'owner.listings.index',   0],
            ['Demandes reçues',     ['owner.requests.index'],                        'inbox', 'owner.requests.*',       0],
            ['Réservations',        ['owner.reservations.index'],                    'calendar', 'owner.reservations.*', $ownerPendingRes],
            ['Visites programmées', ['owner.visits.index'],                          'clock', 'owner.visits.*',         $ownerPendingVisits],
            ['Messages',            ['conversations.index'],                         'chat',  'conversations.*',        0],
            ['Avis',                ['owner.reviews.index'],                         'star',  'owner.reviews.*',        $ownerUnansweredReviews],
            ['Statistiques',        ['owner.stats'],                                 'chart', 'owner.stats',            0],
            ['Rapports et revenus', ['owner.reports'],                               'money', 'owner.reports*',         0],
            ['Notifications',       ['owner.notifications'],                         'bell',  'owner.notifications*',   $ownerUnread],
            ['Vérification',        ['owner.verification'],                          'shield', 'owner.verification*',   0],
            ['Mon profil',          ['profile.edit'],                                'user',  'profile.*',              0],
        ],
        'student' => [
            ['Mon espace',        ['dashboard'],            'grid',     'dashboard',        0],
            ['Accueil',           ['home'],                 'home',     'home',             0],
            ['Logements',         ['listings.index'],       'search',   'listings.*',       0],
            ['Mes favoris',       ['favorites.index'],      'heart',    'favorites.*',      0],
            ['Messages',          ['conversations.index'],  'chat',     'conversations.*',  0],
            ['Mes demandes',      ['requests.index'],       'calendar', 'requests.*',       0],
            ['Visites programmées', ['student.visits.index'],   'clock',    'student.visits.*',    $studentNewVisits],
            ['Carte des logements', ['student.map'],            'pin',      'student.map',         0],
            ['Mes avis',            ['student.reviews.index'],  'star',     'student.reviews.*',   0],
            ['Mes documents',       ['student.documents.index'],'doc',      'student.documents.*', 0],
            ['Colocation',        ['roommates.index'],      'users',    'roommates.*',      0],
            ['Guide de la ville', ['guide.index'],          'book',     'guide.*',          0],
            ['Mon budget',        ['budget.index'],         'wallet',   'budget.*',         0],
            ['Notifications',     ['notifications.index'],  'bell',     'notifications.*',  0],
            ['Mon profil',        ['profile.edit'],         'user',     'profile.*',        0],
            ['Aide',              ['help.index'],           'help',     'help.*',           0],
        ],
    ];
@endphp

@if ($role === 'admin')
    <div class="adm-nav-title">Administration</div>
@endif

@foreach ($menus[$role] ?? $menus['student'] as [$label, $candidates, $icon, $pattern, $badge])
    @php $routeName = collect($candidates)->first(fn ($r) => \Illuminate\Support\Facades\Route::has($r)); @endphp
    @if ($routeName)
        <a href="{{ route($routeName) }}" class="adm-link {{ request()->routeIs($pattern) ? 'is-active' : '' }}">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"
                 stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$icon] !!}</svg>
            <span>{{ $label }}</span>
            @if ($badge > 0)
                <em class="adm-badge">{{ $badge > 99 ? '99+' : $badge }}</em>
            @endif
        </a>
    @endif
@endforeach
