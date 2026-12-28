<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OwnerNotifications
{
    /** Date de dernière lecture (colonne users.notifications_seen_at, sinon session). */
    public static function seenAt(int $ownerId): ?string
    {
        try {
            if (Schema::hasColumn('users', 'notifications_seen_at')) {
                return DB::table('users')->where('id', $ownerId)->value('notifications_seen_at');
            }
        } catch (\Throwable $e) {
        }

        return session('owner_notifications_seen_at');
    }

    public static function markAllRead(int $ownerId): void
    {
        try {
            if (Schema::hasColumn('users', 'notifications_seen_at')) {
                DB::table('users')->where('id', $ownerId)->update(['notifications_seen_at' => now()]);
                return;
            }
        } catch (\Throwable $e) {
        }

        session(['owner_notifications_seen_at' => now()->toDateTimeString()]);
    }

    /** Fil des 30 derniers jours : demandes de visite, messages non lus, annonces validées/refusées. */
    public static function feed(int $ownerId): Collection
    {
        $since = now()->subDays(30);
        $events = collect();

        // 1) Nouvelles demandes de visite sur mes annonces
        try {
            if (Schema::hasTable('visit_requests') && Schema::hasTable('listings')) {
                $q = DB::table('visit_requests')
                    ->join('listings', 'listings.id', '=', 'visit_requests.listing_id')
                    ->where('listings.user_id', $ownerId)
                    ->where('visit_requests.created_at', '>=', $since)
                    ->select('listings.title', 'visit_requests.created_at');

                if (Schema::hasColumn('visit_requests', 'student_id')) {
                    $q->leftJoin('users', 'users.id', '=', 'visit_requests.student_id')->addSelect('users.name as student');
                }

                foreach ($q->latest('visit_requests.created_at')->limit(15)->get() as $r) {
                    $who = $r->student ?? 'Un étudiant';
                    $events->push([
                        'type' => 'request',
                        'text' => "{$who} a demandé une visite pour « {$r->title} »",
                        'at'   => $r->created_at,
                        'url'  => \Route::has('owner.requests.index') ? route('owner.requests.index') : '#',
                    ]);
                }
            }
        } catch (\Throwable $e) {
        }

        // 1 bis) Nouvelles demandes de réservation
        try {
            if (Schema::hasTable('reservations') && Schema::hasTable('listings')) {
                $rows = DB::table('reservations')
                    ->join('listings', 'listings.id', '=', 'reservations.listing_id')
                    ->leftJoin('users', 'users.id', '=', 'reservations.student_id')
                    ->where('listings.user_id', $ownerId)
                    ->where('reservations.status', 'pending')
                    ->where('reservations.created_at', '>=', $since)
                    ->latest('reservations.created_at')
                    ->limit(15)
                    ->get(['listings.title', 'users.name as student', 'reservations.start_date', 'reservations.end_date', 'reservations.created_at']);

                foreach ($rows as $r) {
                    $who = $r->student ?? 'Un étudiant';
                    $events->push([
                        'type' => 'reservation',
                        'text' => "{$who} demande une réservation pour « {$r->title} » du "
                            . \Carbon\Carbon::parse($r->start_date)->format('d/m/Y') . ' au '
                            . \Carbon\Carbon::parse($r->end_date)->format('d/m/Y'),
                        'at'   => $r->created_at,
                        'url'  => \Route::has('owner.reservations.index') ? route('owner.reservations.index') : '#',
                    ]);
                }
            }
        } catch (\Throwable $e) {
        }

        // 2) Messages non lus, regroupés par conversation
        try {
            if (Schema::hasTable('messages') && Schema::hasTable('conversations')) {
                $rows = DB::table('messages')
                    ->join('conversations', 'conversations.id', '=', 'messages.conversation_id')
                    ->leftJoin('users', 'users.id', '=', 'conversations.student_id')
                    ->where('conversations.owner_id', $ownerId)
                    ->where('messages.sender_id', '!=', $ownerId)
                    ->whereNull('messages.read_at')
                    ->groupBy('conversations.id', 'users.name')
                    ->select('conversations.id', 'users.name', DB::raw('COUNT(*) as n'), DB::raw('MAX(messages.created_at) as last_at'))
                    ->orderByDesc('last_at')
                    ->limit(15)
                    ->get();

                foreach ($rows as $r) {
                    $who = $r->name ?? 'Un étudiant';
                    $events->push([
                        'type' => 'message',
                        'text' => $r->n > 1 ? "{$who} vous a envoyé {$r->n} messages" : "{$who} vous a envoyé un message",
                        'at'   => $r->last_at,
                        'url'  => \Route::has('conversations.show') ? route('conversations.show', $r->id) : '#',
                    ]);
                }
            }
        } catch (\Throwable $e) {
        }

        // 2 bis) Nouveaux avis sur mes annonces
        try {
            if (Schema::hasTable('reviews') && Schema::hasTable('listings')) {
                $rows = DB::table('reviews')
                    ->join('listings', 'listings.id', '=', 'reviews.listing_id')
                    ->leftJoin('users', 'users.id', '=', 'reviews.student_id')
                    ->where('listings.user_id', $ownerId)
                    ->where('reviews.created_at', '>=', $since)
                    ->latest('reviews.created_at')
                    ->limit(15)
                    ->get(['listings.title', 'users.name as student', 'reviews.rating', 'reviews.created_at']);

                foreach ($rows as $r) {
                    $who = $r->student ?? 'Un étudiant';
                    $events->push([
                        'type' => 'review',
                        'text' => "{$who} a laissé un avis {$r->rating}/5 sur « {$r->title} »",
                        'at'   => $r->created_at,
                        'url'  => \Route::has('owner.reviews.index') ? route('owner.reviews.index') : '#',
                    ]);
                }
            }
        } catch (\Throwable $e) {
        }

        // 2 ter) Décision sur la vérification du compte
        try {
            if (Schema::hasTable('owner_verifications')) {
                $v = DB::table('owner_verifications')
                    ->where('user_id', $ownerId)
                    ->whereIn('status', ['approved', 'rejected'])
                    ->where('reviewed_at', '>=', $since)
                    ->first();

                if ($v) {
                    $ok = $v->status === 'approved';
                    $events->push([
                        'type' => $ok ? 'approved' : 'rejected',
                        'text' => $ok ? 'Votre compte propriétaire a été vérifié' : 'Votre dossier de vérification a été refusé',
                        'at'   => $v->reviewed_at,
                        'url'  => \Route::has('owner.verification') ? route('owner.verification') : '#',
                    ]);
                }
            }
        } catch (\Throwable $e) {
        }

        // 3) Annonces validées ou refusées par l'administrateur
        try {
            if (Schema::hasTable('listings') && Schema::hasColumn('listings', 'updated_at')) {
                $rows = DB::table('listings')
                    ->where('user_id', $ownerId)
                    ->whereIn('status', ['approved', 'rejected'])
                    ->where('updated_at', '>=', $since)
                    ->latest('updated_at')
                    ->limit(15)
                    ->get(['title', 'status', 'updated_at']);

                foreach ($rows as $l) {
                    $ok = $l->status === 'approved';
                    $events->push([
                        'type' => $ok ? 'approved' : 'rejected',
                        'text' => $ok ? "Votre annonce « {$l->title} » a été validée" : "Votre annonce « {$l->title} » a été refusée",
                        'at'   => $l->updated_at,
                        'url'  => \Route::has('owner.listings.index') ? route('owner.listings.index') : '#',
                    ]);
                }
            }
        } catch (\Throwable $e) {
        }

        return $events->sortByDesc('at')->take(40)->values();
    }

    public static function unreadCount(int $ownerId): int
    {
        $seen = self::seenAt($ownerId);

        return self::feed($ownerId)
            ->filter(fn ($e) => ! $seen || strtotime((string) $e['at']) > strtotime((string) $seen))
            ->count();
    }
}
