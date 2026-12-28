<?php

namespace App\Http\Controllers;

use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminExtraController extends Controller
{
    /* ------------------------------------------------------------ Signalements */

    public function reports(Request $request)
    {
        $status = $request->query('status', 'open');

        $query = DB::table('reports')
            ->leftJoin('listings', 'listings.id', '=', 'reports.listing_id')
            ->leftJoin('users', 'users.id', '=', 'reports.user_id')
            ->select('reports.*', 'listings.title as listing_title', 'users.name as reporter_name')
            ->orderByDesc('reports.id');

        if (in_array($status, ['open', 'resolved', 'dismissed'], true)) {
            $query->where('reports.status', $status);
        }

        return view('admin.reports', [
            'reports' => $query->paginate(15)->withQueryString(),
            'status'  => $status,
            'counts'  => DB::table('reports')->select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function updateReport(Request $request, int $id)
    {
        $data = $request->validate([
            'status'     => 'required|in:resolved,dismissed',
            'admin_note' => 'nullable|string|max:1000',
        ]);

        DB::table('reports')->where('id', $id)->update($data + [
            'handled_at' => now(),
            'updated_at' => now(),
        ]);

        ActivityLog::record('report.' . $data['status'], "Signalement #{$id} marqué « {$data['status']} »");

        return back()->with('success', 'Signalement mis à jour.');
    }

    /* ------------------------------------------------- Messages et réclamations */

    public function tickets(Request $request)
    {
        $status = $request->query('status', 'open');

        $query = DB::table('support_tickets')
            ->leftJoin('users', 'users.id', '=', 'support_tickets.user_id')
            ->select('support_tickets.*', 'users.name as user_name', 'users.email as user_email')
            ->orderByDesc('support_tickets.id');

        if (in_array($status, ['open', 'answered', 'closed'], true)) {
            $query->where('support_tickets.status', $status);
        }

        return view('admin.tickets', [
            'tickets' => $query->paginate(15)->withQueryString(),
            'status'  => $status,
        ]);
    }

    public function replyTicket(Request $request, int $id)
    {
        $data = $request->validate(['admin_reply' => 'required|string|max:3000']);

        DB::table('support_tickets')->where('id', $id)->update([
            'admin_reply' => $data['admin_reply'],
            'status'      => 'answered',
            'replied_at'  => now(),
            'updated_at'  => now(),
        ]);

        ActivityLog::record('ticket.replied', "Réponse à la réclamation #{$id}");

        return back()->with('success', 'Réponse enregistrée.');
    }

    public function closeTicket(int $id)
    {
        DB::table('support_tickets')->where('id', $id)->update(['status' => 'closed', 'updated_at' => now()]);
        ActivityLog::record('ticket.closed', "Réclamation #{$id} clôturée");

        return back()->with('success', 'Réclamation clôturée.');
    }

    /* ------------------------------------------------------------ Notifications */

    /** Fil d'événements construit à partir des données existantes (pas de table en plus). */
    public function notifications()
    {
        $events = collect();

        $events = $events->merge(
            DB::table('users')->latest('created_at')->limit(10)->get(['name', 'role', 'created_at'])
                ->map(fn ($u) => ['icon' => 'user', 'text' => "Nouvelle inscription : {$u->name} ({$u->role})", 'at' => $u->created_at])
        );

        $events = $events->merge(
            DB::table('listings')->where('status', 'pending')->latest('created_at')->limit(10)->get(['title', 'created_at'])
                ->map(fn ($l) => ['icon' => 'home', 'text' => "Annonce à valider : {$l->title}", 'at' => $l->created_at])
        );

        if (Schema::hasTable('reports') && Schema::hasColumn('reports', 'status')) {
            $events = $events->merge(
                DB::table('reports')->where('status', 'open')->latest('created_at')->limit(10)->get(['id', 'reason', 'created_at'])
                    ->map(fn ($r) => ['icon' => 'flag', 'text' => "Signalement #{$r->id}" . ($r->reason ? " : {$r->reason}" : ''), 'at' => $r->created_at])
            );
        }

        $events = $events->merge(
            DB::table('support_tickets')->where('status', 'open')->latest('created_at')->limit(10)->get(['subject', 'created_at'])
                ->map(fn ($t) => ['icon' => 'mail', 'text' => "Nouvelle réclamation : {$t->subject}", 'at' => $t->created_at])
        );

        return view('admin.notifications', [
            'events' => $events->sortByDesc('at')->take(30)->values(),
        ]);
    }

    /* ------------------------------------------------- Historique des activités */

    public function activity(Request $request)
    {
        $query = DB::table('activity_logs')
            ->leftJoin('users', 'users.id', '=', 'activity_logs.user_id')
            ->select('activity_logs.*', 'users.name as user_name')
            ->orderByDesc('activity_logs.id');

        if ($search = $request->query('q')) {
            $query->where('activity_logs.description', 'like', "%{$search}%");
        }

        return view('admin.activity', ['logs' => $query->paginate(20)->withQueryString()]);
    }

    /* ---------------------------------------------------------------- Paramètres */

    private const SETTINGS = [
        'site_name'         => 'SakanÉtudiant',
        'contact_email'     => '',
        'support_whatsapp'  => '',
        'max_photos'        => '8',
        'require_approval'  => '1',
    ];

    public function settings()
    {
        $stored = Schema::hasTable('settings') ? DB::table('settings')->pluck('value', 'key')->all() : [];

        return view('admin.settings', ['values' => array_merge(self::SETTINGS, $stored)]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'site_name'        => 'required|string|max:80',
            'contact_email'    => 'nullable|email|max:120',
            'support_whatsapp' => 'nullable|string|max:20',
            'max_photos'       => 'required|integer|min:1|max:20',
        ]);
        $data['require_approval'] = $request->boolean('require_approval') ? '1' : '0';

        foreach ($data as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => (string) $value]);
        }

        ActivityLog::record('settings.updated', 'Paramètres du site modifiés');

        return back()->with('success', 'Paramètres enregistrés.');
    }

    /* ------------------------------------------------------- Export (rapports) */

    public function export(string $type)
    {
        abort_unless(in_array($type, ['users', 'listings'], true), 404);

        $rows = $type === 'users'
            ? DB::table('users')->get(['id', 'name', 'email', 'role', 'created_at'])
            : DB::table('listings')->get(['id', 'title', 'type', 'city', 'price', 'status', 'created_at']);

        ActivityLog::record('export.' . $type, "Export CSV : {$type}");

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM pour Excel
            if ($rows->isNotEmpty()) {
                fputcsv($out, array_keys((array) $rows->first()), ';');
                foreach ($rows as $row) fputcsv($out, (array) $row, ';');
            }
            fclose($out);
        }, "{$type}-" . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
