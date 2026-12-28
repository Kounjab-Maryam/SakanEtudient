<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class StudentDocumentController extends Controller
{
    public const TYPES = [
        'enrollment' => 'Certificat de scolarité / inscription',
        'id'         => 'CIN / Passeport',
        'contract'   => 'Contrat de location',
        'receipt'    => 'Quittance / preuve de paiement',
        'other'      => 'Autre document',
    ];

    /** Documents souvent demandés par les propriétaires. */
    public const ESSENTIAL = ['enrollment', 'id'];

    private const MAX_DOCS = 20;

    private function guard(): void
    {
        abort_unless(auth()->user()->role === 'student', 403);
    }

    private function mine(int $id)
    {
        $doc = DB::table('student_documents')->where('id', $id)->where('student_id', auth()->id())->first();
        abort_unless($doc, 404);
        return $doc;
    }

    public function index()
    {
        $this->guard();

        $documents = DB::table('student_documents')
            ->where('student_id', auth()->id())
            ->orderByDesc('created_at')->get()
            ->map(function ($d) {
                $d->ext = strtolower(pathinfo($d->original_name ?: $d->file_path, PATHINFO_EXTENSION));
                $d->is_image = in_array($d->ext, ['jpg', 'jpeg', 'png']);
                return $d;
            });

        $byType = $documents->groupBy('type')->map->count();

        return view('student.documents', [
            'documents'  => $documents,
            'types'      => self::TYPES,
            'essential'  => self::ESSENTIAL,
            'byType'     => $byType,
            'totalSize'  => (int) $documents->sum('size'),
            'maxDocs'    => self::MAX_DOCS,
        ]);
    }

    public function store(Request $request)
    {
        $this->guard();

        $data = $request->validate([
            'type'  => ['required', Rule::in(array_keys(self::TYPES))],
            'title' => 'nullable|string|max:150',
            'file'  => 'required|file|mimes:pdf,jpg,jpeg,png|max:4096',
        ], [
            'file.required' => 'Choisissez un fichier.',
            'file.max'      => 'Le fichier ne doit pas dépasser 4 Mo.',
            'file.mimes'    => 'Formats acceptés : PDF, JPG, PNG.',
            'file.uploaded' => 'Le fichier n\'a pas pu être envoyé (taille trop grande ?).',
        ]);

        $count = DB::table('student_documents')->where('student_id', auth()->id())->count();
        if ($count >= self::MAX_DOCS) {
            return back()->withErrors(['file' => 'Vous avez atteint la limite de ' . self::MAX_DOCS . ' documents.']);
        }

        $file = $request->file('file');
        $path = $file->store('student-documents/' . auth()->id(), 'local');

        DB::table('student_documents')->insert([
            'student_id'    => auth()->id(),
            'type'          => $data['type'],
            'title'         => trim($data['title'] ?? '') ?: self::TYPES[$data['type']],
            'file_path'     => $path,
            'original_name' => $file->getClientOriginalName(),
            'size'          => $file->getSize(),
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        return back()->with('success', 'Document ajouté.');
    }

    /** Ouvre le fichier dans le navigateur (aperçu), réservé à son propriétaire. */
    public function preview(int $id)
    {
        $this->guard();
        $doc = $this->mine($id);
        abort_unless(Storage::disk('local')->exists($doc->file_path), 404);

        return Storage::disk('local')->response($doc->file_path, $doc->original_name ?: basename($doc->file_path));
    }

    public function download(int $id)
    {
        $this->guard();
        $doc = $this->mine($id);
        abort_unless(Storage::disk('local')->exists($doc->file_path), 404);

        return Storage::disk('local')->download($doc->file_path, $doc->original_name ?: basename($doc->file_path));
    }

    public function update(Request $request, int $id)
    {
        $this->guard();
        $this->mine($id);

        $data = $request->validate([
            'title' => 'required|string|max:150',
            'type'  => ['required', Rule::in(array_keys(self::TYPES))],
        ]);

        DB::table('student_documents')->where('id', $id)->update([
            'title'      => trim($data['title']),
            'type'       => $data['type'],
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Document mis à jour.');
    }

    public function destroy(int $id)
    {
        $this->guard();
        $doc = $this->mine($id);

        Storage::disk('local')->delete($doc->file_path);
        DB::table('student_documents')->where('id', $id)->delete();

        return back()->with('success', 'Document supprimé.');
    }
}
