@extends('layouts.app')

@section('content')
@include('partials.student-ui')
@php
    $fmt = fn ($b) => $b >= 1048576 ? number_format($b / 1048576, 1, ',', '') . ' Mo' : max(1, round($b / 1024)) . ' Ko';
    $colors = ['enrollment' => '#2563eb', 'id' => '#7c3aed', 'contract' => '#b45309', 'receipt' => '#0f766e', 'other' => '#6b7280'];
    $have = collect($essential)->filter(fn ($t) => ($byType[$t] ?? 0) > 0)->count();
    $pct = count($essential) ? round($have / count($essential) * 100) : 100;
@endphp

<style>
.dc-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:16px}
.dc-stat{background:#fff;border:1px solid #e3e8e4;border-radius:14px;padding:14px 16px}
.dc-stat small{display:block;color:#6b7280;font-size:12px;text-transform:uppercase;letter-spacing:.05em}
.dc-stat b{font-size:24px;color:#1f3d2b}
.dc-bar{height:8px;background:#e8eee9;border-radius:999px;overflow:hidden;margin-top:8px}
.dc-bar i{display:block;height:100%;background:#1f3d2b;border-radius:999px}
.dc-check{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
.dc-chip{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:999px;font-size:13px;font-weight:600}
.dc-chip.ok{background:#e3f4e8;color:#1b7a3d}
.dc-chip.no{background:#fff4e0;color:#b45309}
.dc-drop{border:2px dashed #b8c7bd;border-radius:14px;padding:26px;text-align:center;cursor:pointer;background:#f8faf8;transition:.15s;display:block}
.dc-drop:hover,.dc-drop.over{border-color:#1f3d2b;background:#eef5f0}
.dc-drop input{display:none}
.dc-drop strong{display:block;font-size:15px;color:#1f3d2b}
.dc-drop span{font-size:13px;color:#6b7280}
.dc-picked{display:none;align-items:center;gap:12px;margin-top:12px;padding:10px 12px;background:#fff;border:1px solid #d6ddd8;border-radius:12px}
.dc-picked.show{display:flex}
.dc-picked img{width:44px;height:44px;object-fit:cover;border-radius:8px}
.dc-picked .nm{font-weight:600;font-size:14px;word-break:break-all}
.dc-picked .sz{font-size:12px;color:#6b7280}
.dc-picked button{margin-left:auto;background:none;border:0;color:#b91c1c;font-weight:700;cursor:pointer;font-size:18px}
.dc-form2{display:grid;grid-template-columns:1fr 1fr auto;gap:12px;align-items:end;margin-top:14px}
.dc-form2 label{display:block;font-size:13px;font-weight:600;margin-bottom:4px;color:#374151}
.dc-form2 select,.dc-form2 input{width:100%;padding:10px 12px;border:1px solid #d6ddd8;border-radius:10px;font-size:14px;box-sizing:border-box;font-family:inherit;height:42px}
.dc-form2 .su-btn{height:42px}
.dc-tools{display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin:6px 0 12px}
.dc-tools input{flex:1;min-width:200px;padding:9px 14px;border:1px solid #d6ddd8;border-radius:999px;font-size:14px}
.dc-filter{padding:7px 14px;border-radius:999px;border:0;background:#f1f5f2;color:#1f3d2b;font-weight:600;font-size:13px;cursor:pointer}
.dc-filter.active{background:#1f3d2b;color:#fff}
.dc-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(310px,1fr));gap:12px}
.dc-doc{background:#fff;border:1px solid #e3e8e4;border-radius:14px;padding:14px;display:flex;flex-direction:column;gap:10px}
.dc-head{display:flex;gap:12px;align-items:center}
.dc-thumb{width:56px;height:56px;border-radius:10px;flex:none;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:13px;overflow:hidden;background:#6b7280}
.dc-thumb img{width:100%;height:100%;object-fit:cover}
.dc-name{font-weight:700;font-size:15px;word-break:break-word}
.dc-sub{font-size:12px;color:#6b7280;margin-top:2px}
.dc-tag{display:inline-block;font-size:11px;font-weight:700;padding:2px 9px;border-radius:999px;color:#fff;margin-top:4px}
.dc-edit{display:none;gap:8px;flex-wrap:wrap}
.dc-edit.show{display:flex}
.dc-edit input,.dc-edit select{padding:8px 10px;border:1px solid #d6ddd8;border-radius:8px;font-size:13px;flex:1;min-width:120px}
@media(max-width:700px){.dc-form2{grid-template-columns:1fr}}
</style>

<div class="su-wrap">
    <div class="su-head">
        <h1>Mes documents</h1>
        <p>Gardez ici les pièces utiles pour vos demandes de logement. Ils sont privés : seuls vous pouvez les voir et les télécharger.</p>
    </div>

    @if(session('success'))<div class="su-ok">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="su-err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    {{-- Résumé --}}
    <div class="dc-stats">
        <div class="dc-stat"><small>Documents</small><b>{{ $documents->count() }}</b> <span class="su-meta">/ {{ $maxDocs }}</span></div>
        <div class="dc-stat"><small>Espace utilisé</small><b>{{ $totalSize ? $fmt($totalSize) : '0 Ko' }}</b></div>
        <div class="dc-stat">
            <small>Dossier prêt</small><b>{{ $pct }}%</b>
            <div class="dc-bar"><i style="width:{{ $pct }}%"></i></div>
            <div class="dc-check">
                @foreach($essential as $t)
                    @if(($byType[$t] ?? 0) > 0)<span class="dc-chip ok">✔ {{ $types[$t] }}</span>
                    @else<span class="dc-chip no">À ajouter : {{ $types[$t] }}</span>@endif
                @endforeach
            </div>
        </div>
    </div>

    {{-- Ajout --}}
    <div class="su-card">
        <div class="su-title" style="margin-bottom:12px">Ajouter un document</div>
        <form method="POST" action="{{ route('student.documents.store') }}" enctype="multipart/form-data" id="dc-upload">
            @csrf
            <label class="dc-drop" id="dc-drop">
                <input type="file" name="file" id="dc-file" accept=".pdf,.jpg,.jpeg,.png" required>
                <strong>Glissez un fichier ici ou cliquez pour choisir</strong>
                <span>PDF, JPG ou PNG · 4 Mo maximum</span>
            </label>
            <div class="dc-picked" id="dc-picked">
                <img id="dc-pimg" alt="" style="display:none">
                <div><div class="nm" id="dc-pname"></div><div class="sz" id="dc-psize"></div></div>
                <button type="button" id="dc-clear" title="Retirer">×</button>
            </div>
            <div class="su-err" id="dc-err" style="display:none;margin-top:12px"></div>

            <div class="dc-form2">
                <div>
                    <label>Type de document</label>
                    <select name="type">
                        @foreach($types as $k=>$label)<option value="{{ $k }}" {{ old('type')===$k?'selected':'' }}>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label>Titre (facultatif)</label>
                    <input type="text" name="title" maxlength="150" value="{{ old('title') }}" placeholder="Ex : Certificat 2026/2027">
                </div>
                <div><button class="su-btn" type="submit" id="dc-submit">Ajouter</button></div>
            </div>
        </form>
    </div>

    {{-- Liste --}}
    <div class="su-section">Mes fichiers ({{ $documents->count() }})</div>

    @if($documents->count())
        <div class="dc-tools">
            <input type="search" id="dc-search" placeholder="Rechercher un document…">
            <button type="button" class="dc-filter active" data-type="">Tous</button>
            @foreach($types as $k=>$label)
                @if(($byType[$k] ?? 0) > 0)
                    <button type="button" class="dc-filter" data-type="{{ $k }}">{{ \Illuminate\Support\Str::before($label, ' /') }} ({{ $byType[$k] }})</button>
                @endif
            @endforeach
        </div>

        <div class="dc-grid" id="dc-grid">
            @foreach($documents as $d)
                <div class="dc-doc" data-type="{{ $d->type }}" data-title="{{ mb_strtolower($d->title . ' ' . $d->original_name) }}">
                    <div class="dc-head">
                        <div class="dc-thumb" style="background:{{ $colors[$d->type] ?? '#6b7280' }}">
                            @if($d->is_image)
                                <img src="{{ route('student.documents.preview', $d->id) }}" alt="" loading="lazy">
                            @else
                                {{ strtoupper($d->ext ?: 'DOC') }}
                            @endif
                        </div>
                        <div style="min-width:0">
                            <div class="dc-name">{{ $d->title }}</div>
                            <div class="dc-sub">
                                {{ \Illuminate\Support\Carbon::parse($d->created_at)->format('d/m/Y') }}
                                @if($d->size) · {{ $fmt($d->size) }}@endif
                            </div>
                            <span class="dc-tag" style="background:{{ $colors[$d->type] ?? '#6b7280' }}">{{ $types[$d->type] ?? 'Document' }}</span>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('student.documents.update', $d->id) }}" class="dc-edit" id="dc-edit-{{ $d->id }}">
                        @csrf @method('PATCH')
                        <input type="text" name="title" value="{{ $d->title }}" maxlength="150" required>
                        <select name="type">
                            @foreach($types as $k=>$label)<option value="{{ $k }}" {{ $d->type===$k?'selected':'' }}>{{ $label }}</option>@endforeach
                        </select>
                        <button class="su-small su-green" type="submit">Enregistrer</button>
                    </form>

                    <div class="su-actions" style="margin-top:0">
                        <a class="su-small su-gray" href="{{ route('student.documents.preview', $d->id) }}" target="_blank" rel="noopener">Aperçu</a>
                        <a class="su-small su-green" href="{{ route('student.documents.download', $d->id) }}">Télécharger</a>
                        <button type="button" class="su-small su-gray" onclick="document.getElementById('dc-edit-{{ $d->id }}').classList.toggle('show')">Renommer</button>
                        <form method="POST" action="{{ route('student.documents.destroy', $d->id) }}" onsubmit="return confirm('Supprimer ce document ?')">
                            @csrf @method('DELETE')
                            <button class="su-small su-red">Supprimer</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="su-empty" id="dc-none" style="display:none">Aucun document ne correspond.</div>
    @else
        <div class="su-empty">Aucun document pour le moment. Ajoutez votre certificat de scolarité et votre CIN pour préparer vos demandes.</div>
    @endif
</div>

<script>
(function () {
    // ----- Envoi : glisser-déposer + vérification avant envoi -----
    const input = document.getElementById('dc-file'), drop = document.getElementById('dc-drop');
    const picked = document.getElementById('dc-picked'), err = document.getElementById('dc-err');
    const pimg = document.getElementById('dc-pimg');
    const MAX = 4 * 1024 * 1024, OK = ['pdf', 'jpg', 'jpeg', 'png'];

    const size = b => b >= 1048576 ? (b / 1048576).toFixed(1).replace('.', ',') + ' Mo' : Math.max(1, Math.round(b / 1024)) + ' Ko';

    function show(msg) { err.textContent = msg; err.style.display = msg ? 'block' : 'none'; }
    function reset() { input.value = ''; picked.classList.remove('show'); pimg.style.display = 'none'; }

    function pick() {
        show('');
        const f = input.files[0];
        if (!f) return reset();
        const ext = f.name.split('.').pop().toLowerCase();
        if (!OK.includes(ext)) { reset(); return show('Formats acceptés : PDF, JPG, PNG.'); }
        if (f.size > MAX) { reset(); return show('Le fichier ne doit pas dépasser 4 Mo (le vôtre : ' + size(f.size) + ').'); }
        document.getElementById('dc-pname').textContent = f.name;
        document.getElementById('dc-psize').textContent = size(f.size);
        if (f.type.startsWith('image/')) { pimg.src = URL.createObjectURL(f); pimg.style.display = 'block'; } else { pimg.style.display = 'none'; }
        picked.classList.add('show');
    }

    input.addEventListener('change', pick);
    document.getElementById('dc-clear').addEventListener('click', () => { reset(); show(''); });
    ['dragenter', 'dragover'].forEach(e => drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(e => drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.remove('over'); }));
    drop.addEventListener('drop', ev => { if (ev.dataTransfer.files.length) { input.files = ev.dataTransfer.files; pick(); } });
    document.getElementById('dc-upload').addEventListener('submit', () => {
        const b = document.getElementById('dc-submit'); b.disabled = true; b.textContent = 'Envoi…';
    });

    // ----- Recherche et filtres -----
    const q = document.getElementById('dc-search');
    if (!q) return;
    const cards = [...document.querySelectorAll('#dc-grid .dc-doc')], none = document.getElementById('dc-none');
    let type = '';
    function apply() {
        const s = q.value.trim().toLowerCase();
        let n = 0;
        cards.forEach(c => {
            const ok = (!type || c.dataset.type === type) && (!s || c.dataset.title.includes(s));
            c.style.display = ok ? '' : 'none';
            if (ok) n++;
        });
        none.style.display = n ? 'none' : 'block';
    }
    q.addEventListener('input', apply);
    document.querySelectorAll('.dc-filter').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('.dc-filter').forEach(x => x.classList.remove('active'));
        b.classList.add('active'); type = b.dataset.type; apply();
    }));
})();
</script>
@endsection
