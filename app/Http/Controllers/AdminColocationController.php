<?php

namespace App\Http\Controllers;

use App\Support\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminColocationController extends Controller
{
    private function firstTable(array $names): ?string
    {
        foreach ($names as $t) {
            if (Schema::hasTable($t)) return $t;
        }
        return null;
    }

    private function firstColumn(?string $table, array $cols): ?string
    {
        if (! $table) return null;
        foreach ($cols as $c) {
            if (Schema::hasColumn($table, $c)) return $c;
        }
        return null;
    }

    private function postsTable(): ?string
    {
        return $this->firstTable(['roommate_posts', 'colocations', 'roommate_listings', 'coloc_posts', 'shared_housing_posts']);
    }

    private function requestsTable(): ?string
    {
        return $this->firstTable(['roommate_requests', 'colocation_requests', 'roommate_applications', 'coloc_requests']);
    }

    private function reportsColumn(): ?string
    {
        return $this->firstColumn('reports', ['roommate_post_id', 'colocation_id', 'roommate_id', 'coloc_id']);
    }

    private function withUser($table, $userCol)
    {
        $q = DB::table($table)->select("$table.*");
        if ($userCol && Schema::hasTable('users')) {
            $q->leftJoin('users', "users.id", '=', "$table.$userCol")
              ->addSelect('users.name as author_name', 'users.email as author_email');
        }
        return $q;
    }

    public function index(Request $request)
    {
        $tab = in_array($request->get('tab'), ['posts', 'requests', 'reports']) ? $request->get('tab') : 'posts';
        $postsTable = $this->postsTable();
        $reqTable = $this->requestsTable();
        $repCol = $this->reportsColumn();

        $counts = [
            'posts'    => $postsTable ? DB::table($postsTable)->count() : 0,
            'requests' => $reqTable ? DB::table($reqTable)->count() : 0,
            'reports'  => ($repCol && Schema::hasTable('reports'))
                ? DB::table('reports')->whereNotNull($repCol)->count() : 0,
        ];

        $rows = null;
        $statusCol = null;
        $q = trim((string) $request->get('q', ''));
        $status = $request->get('status');

        if ($tab === 'posts' && $postsTable) {
            $statusCol = $this->firstColumn($postsTable, ['status']);
            $userCol = $this->firstColumn($postsTable, ['user_id', 'student_id', 'owner_id']);
            $query = $this->withUser($postsTable, $userCol);
            if ($statusCol && $status) $query->where("$postsTable.$statusCol", $status);
            if ($q !== '') {
                $query->where(function ($w) use ($postsTable, $q) {
                    foreach (['title', 'description', 'city', 'neighborhood'] as $c) {
                        if (Schema::hasColumn($postsTable, $c)) $w->orWhere("$postsTable.$c", 'like', "%$q%");
                    }
                });
            }
            $rows = $query->orderByDesc("$postsTable.id")->paginate(15)->withQueryString();
        } elseif ($tab === 'requests' && $reqTable) {
            $statusCol = $this->firstColumn($reqTable, ['status']);
            $userCol = $this->firstColumn($reqTable, ['user_id', 'student_id', 'applicant_id', 'sender_id']);
            $query = $this->withUser($reqTable, $userCol);
            if ($statusCol && $status) $query->where("$reqTable.$statusCol", $status);
            $rows = $query->orderByDesc("$reqTable.id")->paginate(15)->withQueryString();
        } elseif ($tab === 'reports' && $repCol && Schema::hasTable('reports')) {
            $statusCol = $this->firstColumn('reports', ['status']);
            $userCol = $this->firstColumn('reports', ['user_id']);
            $query = $this->withUser('reports', $userCol)->whereNotNull("reports.$repCol");
            if ($statusCol && $status) $query->where("reports.$statusCol", $status);
            $rows = $query->orderByDesc('reports.id')->paginate(15)->withQueryString();
        }

        return view('admin.colocations', compact(
            'tab', 'rows', 'counts', 'statusCol', 'q', 'status', 'postsTable', 'reqTable', 'repCol'
        ));
    }

    public function updatePost(Request $request, int $id)
    {
        return $this->setStatus($this->postsTable(), $id, $request, 'colocation.post');
    }

    public function updateRequest(Request $request, int $id)
    {
        return $this->setStatus($this->requestsTable(), $id, $request, 'colocation.request');
    }

    private function setStatus(?string $table, int $id, Request $request, string $log)
    {
        abort_unless($table && Schema::hasColumn($table, 'status'), 404);
        $data = $request->validate(['status' => 'required|string|max:20']);
        DB::table($table)->where('id', $id)->update(['status' => $data['status']]
            + (Schema::hasColumn($table, 'updated_at') ? ['updated_at' => now()] : []));
        if (class_exists(ActivityLog::class)) {
            ActivityLog::record($log . '.status', "Colocation #{$id} : statut « {$data['status']} »");
        }
        return back()->with('success', 'Statut mis à jour.');
    }

    public function destroyPost(int $id)
    {
        $table = $this->postsTable();
        abort_unless($table, 404);
        DB::table($table)->where('id', $id)->delete();
        if (class_exists(ActivityLog::class)) {
            ActivityLog::record('colocation.post.deleted', "Annonce de colocation #{$id} supprimée");
        }
        return back()->with('success', 'Annonce de colocation supprimée.');
    }
}
