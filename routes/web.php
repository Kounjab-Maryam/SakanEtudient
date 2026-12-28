<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\VisitRequestController;
use App\Http\Controllers\RoommateController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\OwnerListingController;
use App\Http\Controllers\OwnerRequestController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminExtraController;
use App\Http\Controllers\AdminStatsController;
use App\Http\Controllers\AdminColocationController;
use App\Http\Controllers\AdminVisitController;
use App\Http\Controllers\OwnerStatsController;
use App\Http\Controllers\OwnerNotificationController;
use App\Http\Controllers\OwnerReservationController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\OwnerReviewController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\OwnerVerificationController;
use App\Http\Controllers\AdminVerificationController;
use App\Http\Controllers\OwnerReportController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\StudentVisitController;
use App\Http\Controllers\OwnerVisitController;
use App\Http\Controllers\StudentReviewController;
use App\Http\Controllers\StudentDocumentController;
use App\Http\Controllers\StudentMapController;
// Page d'accueil
Route::get('/', [HomeController::class, 'index'])->name('home');

// Logements (liste publique ; le détail d'une annonce demande une connexion, voir plus bas)
Route::get('/logements', [CatalogController::class, 'index'])->name('listings.index');

// Inscription
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');

// Connexion
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');

// Routes protégées
Route::middleware('auth')->group(function () {

    // Tableau de bord (chiffres réels selon le rôle)
    Route::get('/dashboard', function () {
        $user = auth()->user();
        $me = $user->id;

        $unread = DB::table('messages')
            ->join('conversations', 'conversations.id', '=', 'messages.conversation_id')
            ->where(function ($q) use ($me) {
                $q->where('conversations.student_id', $me)->orWhere('conversations.owner_id', $me);
            })
            ->where('messages.sender_id', '!=', $me)
            ->whereNull('messages.read_at')
            ->count();

        $stats = match ($user->role) {
            'owner' => [
                'Mes annonces'     => DB::table('listings')->where('user_id', $me)->count(),
                'Approuvées'       => DB::table('listings')->where('user_id', $me)->where('status', 'approved')->count(),
                'En attente'       => DB::table('listings')->where('user_id', $me)->where('status', 'pending')->count(),
                'Messages non lus' => $unread,
            ],
            'admin' => [
                'Utilisateurs'   => DB::table('users')->count(),
                'Annonces'       => DB::table('listings')->count(),
                'À valider'      => DB::table('listings')->where('status', 'pending')->count(),
                'Établissements' => DB::table('establishments')->count(),
            ],
            default => [
                'Mes favoris'           => DB::table('favorites')->where('user_id', $me)->count(),
                'Mes demandes'          => DB::table('visit_requests')->where('student_id', $me)->count(),
                'Messages non lus'      => $unread,
                'Logements disponibles' => DB::table('listings')->where('status', 'approved')->where('is_available', true)->count(),
            ],
        };

        $recent = match ($user->role) {
            'owner' => DB::table('listings')->where('user_id', $me)->latest()->limit(5)->get(),
            'admin' => DB::table('listings')->where('status', 'pending')->latest()->limit(5)->get(),
            default => DB::table('listings')->where('status', 'approved')->where('is_available', true)->latest()->limit(5)->get(),
        };

        return view('dashboard', compact('user', 'stats', 'recent'));
    })->name('dashboard');

    // Détail d'une annonce : réservé aux utilisateurs connectés
    Route::get('/logements/{id}', [ListingController::class, 'show'])->whereNumber('id')->name('listings.show');

    // ----- Espace étudiant -----

    // Favoris
    Route::get('/favoris', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favoris/{listing}', [FavoriteController::class, 'toggle'])->name('favorites.toggle');

    // Messages (étudiants et propriétaires)
    Route::get('/messages', [ConversationController::class, 'index'])->name('conversations.index');
    Route::post('/messages', [ConversationController::class, 'store'])->name('conversations.store');
    Route::get('/messages/{id}', [ConversationController::class, 'show'])->whereNumber('id')->name('conversations.show');
    Route::post('/messages/{id}', [ConversationController::class, 'send'])->whereNumber('id')->name('conversations.send');

    // Demandes de visite
    Route::get('/demandes', [VisitRequestController::class, 'index'])->name('requests.index');
    Route::post('/demandes', [VisitRequestController::class, 'store'])->name('requests.store');
    Route::delete('/demandes/{id}', [VisitRequestController::class, 'destroy'])->whereNumber('id')->name('requests.destroy');

    // Colocation
    Route::get('/colocation', [RoommateController::class, 'index'])->name('roommates.index');
    Route::post('/colocation', [RoommateController::class, 'store'])->name('roommates.store');
    Route::delete('/colocation/{id}', [RoommateController::class, 'destroy'])->whereNumber('id')->name('roommates.destroy');

    // Pages utiles
    Route::get('/budget', [PageController::class, 'budget'])->name('budget.index');
    Route::get('/guide', [PageController::class, 'guide'])->name('guide.index');
    Route::get('/notifications', [PageController::class, 'notifications'])->name('notifications.index');
    Route::get('/aide', [PageController::class, 'help'])->name('help.index');

    // Réservations (étudiant)
    Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
    Route::post('/avis', [ReviewController::class, 'store'])->name('reviews.store');

    // Visites programmées (étudiant)
    Route::get('/mes-visites', [StudentVisitController::class, 'index'])->name('student.visits.index');
    Route::post('/mes-visites', [StudentVisitController::class, 'store'])->name('student.visits.store');
    Route::delete('/mes-visites/{id}', [StudentVisitController::class, 'destroy'])->whereNumber('id')->name('student.visits.destroy');

    // Mes avis (étudiant)
    Route::get('/mes-avis', [StudentReviewController::class, 'index'])->name('student.reviews.index');
    Route::post('/mes-avis', [StudentReviewController::class, 'store'])->name('student.reviews.store');
    Route::patch('/mes-avis/{id}', [StudentReviewController::class, 'update'])->whereNumber('id')->name('student.reviews.update');
    Route::delete('/mes-avis/{id}', [StudentReviewController::class, 'destroy'])->whereNumber('id')->name('student.reviews.destroy');

    // Mes documents (étudiant)
    Route::get('/mes-documents', [StudentDocumentController::class, 'index'])->name('student.documents.index');
    Route::post('/mes-documents', [StudentDocumentController::class, 'store'])->name('student.documents.store');
    Route::get('/mes-documents/{id}/telecharger', [StudentDocumentController::class, 'download'])->whereNumber('id')->name('student.documents.download');
    Route::get('/mes-documents/{id}/apercu', [StudentDocumentController::class, 'preview'])->whereNumber('id')->name('student.documents.preview');
    Route::patch('/mes-documents/{id}', [StudentDocumentController::class, 'update'])->whereNumber('id')->name('student.documents.update');
    Route::delete('/mes-documents/{id}', [StudentDocumentController::class, 'destroy'])->whereNumber('id')->name('student.documents.destroy');

    // Carte des logements (étudiant)
    Route::get('/carte', [StudentMapController::class, 'index'])->name('student.map');

    // ----- Espace propriétaire -----
    Route::prefix('proprietaire')->group(function () {
    Route::post('/annonces/enregistrer', [OwnerListingController::class, 'store'])->name('owner.listings.store');
    Route::get('/annonces/nouvelle', [OwnerListingController::class, 'create'])->name('listings.create');
    Route::get('/annonces/creer', [OwnerListingController::class, 'create'])->name('owner.listings.create');
        Route::get('/annonces', [OwnerListingController::class, 'index'])->name('owner.listings.index');
        Route::get('/annonces/nouvelle', [OwnerListingController::class, 'create'])->name('listings.create');
        Route::post('/annonces', [OwnerListingController::class, 'store'])->name('listings.store');
        Route::get('/annonces/{id}/modifier', [OwnerListingController::class, 'edit'])->whereNumber('id')->name('owner.listings.edit');
        Route::put('/annonces/{id}', [OwnerListingController::class, 'update'])->whereNumber('id')->name('owner.listings.update');
        Route::patch('/annonces/{id}/disponibilite', [OwnerListingController::class, 'toggle'])->whereNumber('id')->name('owner.listings.toggle');
        Route::delete('/annonces/{id}', [OwnerListingController::class, 'destroy'])->whereNumber('id')->name('owner.listings.destroy');
        Route::delete('/annonces/{id}/photos/{image}', [OwnerListingController::class, 'destroyImage'])->whereNumber('id')->whereNumber('image')->name('owner.listings.images.destroy');
        Route::patch('/annonces/{id}/photos/{image}/principale', [OwnerListingController::class, 'primaryImage'])->whereNumber('id')->whereNumber('image')->name('owner.listings.images.primary');

        Route::get('/demandes', [OwnerRequestController::class, 'index'])->name('owner.requests.index');
        Route::patch('/demandes/{id}', [OwnerRequestController::class, 'update'])->whereNumber('id')->name('owner.requests.update');

        Route::get('/statistiques', [OwnerStatsController::class, 'index'])->name('owner.stats');

        Route::get('/visites', [OwnerVisitController::class, 'index'])->name('owner.visits.index');
        Route::patch('/visites/{id}', [OwnerVisitController::class, 'update'])->whereNumber('id')->name('owner.visits.update');

        Route::get('/reservations', [OwnerReservationController::class, 'index'])->name('owner.reservations.index');
        Route::patch('/reservations/{id}', [OwnerReservationController::class, 'update'])->whereNumber('id')->name('owner.reservations.update');

        Route::get('/avis', [OwnerReviewController::class, 'index'])->name('owner.reviews.index');
        Route::patch('/avis/{id}/repondre', [OwnerReviewController::class, 'reply'])->whereNumber('id')->name('owner.reviews.reply');

        Route::get('/verification', [OwnerVerificationController::class, 'index'])->name('owner.verification');
        Route::post('/verification', [OwnerVerificationController::class, 'store'])->name('owner.verification.store');

        Route::get('/rapports', [OwnerReportController::class, 'index'])->name('owner.reports');
        Route::get('/rapports/export', [OwnerReportController::class, 'export'])->name('owner.reports.export');

        Route::get('/notifications', [OwnerNotificationController::class, 'index'])->name('owner.notifications');
        Route::post('/notifications/lues', [OwnerNotificationController::class, 'markRead'])->name('owner.notifications.read');
    });

    // ----- Espace administrateur -----
    Route::prefix('admin')->group(function () {
        Route::get('/annonces', [AdminController::class, 'listings'])->name('admin.listings.index');
        Route::patch('/annonces/{id}/approuver', [AdminController::class, 'approveListing'])->whereNumber('id')->name('admin.listings.approve');
        Route::patch('/annonces/{id}/refuser', [AdminController::class, 'rejectListing'])->whereNumber('id')->name('admin.listings.reject');
        Route::delete('/annonces/{id}', [AdminController::class, 'destroyListing'])->whereNumber('id')->name('admin.listings.destroy');

        Route::get('/utilisateurs', [AdminController::class, 'users'])->name('admin.users.index');
        Route::delete('/utilisateurs/{id}', [AdminController::class, 'destroyUser'])->whereNumber('id')->name('admin.users.destroy');

        Route::get('/etablissements', [AdminController::class, 'establishments'])->name('admin.establishments.index');
        Route::post('/etablissements', [AdminController::class, 'storeEstablishment'])->name('admin.establishments.store');
        Route::get('/etablissements/{id}/modifier', [AdminController::class, 'editEstablishment'])->whereNumber('id')->name('admin.establishments.edit');
        Route::put('/etablissements/{id}', [AdminController::class, 'updateEstablishment'])->whereNumber('id')->name('admin.establishments.update');
        Route::delete('/etablissements/{id}', [AdminController::class, 'destroyEstablishment'])->whereNumber('id')->name('admin.establishments.destroy');

        Route::get('/statistiques', [AdminStatsController::class, 'index'])->name('admin.stats');

        // Vérifications des propriétaires
        Route::get('/verifications', [AdminVerificationController::class, 'index'])->name('admin.verifications.index');
        Route::patch('/verifications/{id}', [AdminVerificationController::class, 'decide'])->whereNumber('id')->name('admin.verifications.decide');
        Route::get('/verifications/{id}/document/{type}', [AdminVerificationController::class, 'document'])->whereNumber('id')->name('admin.verifications.document');

        // Suivi des visites
        Route::get('/visites', [AdminVisitController::class, 'index'])->name('admin.visits.index');
        Route::patch('/visites/{id}/annuler', [AdminVisitController::class, 'cancel'])->whereNumber('id')->name('admin.visits.cancel');

        // Gestion des colocations
        Route::get('/colocations', [AdminColocationController::class, 'index'])->name('admin.colocations.index');
        Route::patch('/colocations/{id}', [AdminColocationController::class, 'updatePost'])->whereNumber('id')->name('admin.colocations.posts.update');
        Route::delete('/colocations/{id}', [AdminColocationController::class, 'destroyPost'])->whereNumber('id')->name('admin.colocations.posts.destroy');
        Route::patch('/colocations/demandes/{id}', [AdminColocationController::class, 'updateRequest'])->whereNumber('id')->name('admin.colocations.requests.update');

        // Signalements
        Route::get('/signalements', [AdminExtraController::class, 'reports'])->name('admin.reports.index');
        Route::patch('/signalements/{id}', [AdminExtraController::class, 'updateReport'])->whereNumber('id')->name('admin.reports.update');

        // Messages et réclamations
        Route::get('/reclamations', [AdminExtraController::class, 'tickets'])->name('admin.tickets.index');
        Route::patch('/reclamations/{id}/repondre', [AdminExtraController::class, 'replyTicket'])->whereNumber('id')->name('admin.tickets.reply');
        Route::patch('/reclamations/{id}/cloturer', [AdminExtraController::class, 'closeTicket'])->whereNumber('id')->name('admin.tickets.close');

        // Notifications, historique, paramètres, exports
        Route::get('/notifications', [AdminExtraController::class, 'notifications'])->name('admin.notifications');
        Route::get('/historique', [AdminExtraController::class, 'activity'])->name('admin.activity');
        Route::get('/parametres', [AdminExtraController::class, 'settings'])->name('admin.settings');
        Route::put('/parametres', [AdminExtraController::class, 'saveSettings'])->name('admin.settings.save');
        Route::get('/export/{type}', [AdminExtraController::class, 'export'])->name('admin.export');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');
});
