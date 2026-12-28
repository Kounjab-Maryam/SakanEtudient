{{-- resources/views/owner/listings/_form.blade.php --}}
@php
    $v = fn ($field, $default = '') => old($field, $listing->{$field} ?? $default);
@endphp

<form method="POST" action="{{ $action }}" class="form-grid" enctype="multipart/form-data">
    @csrf
    @if (isset($method) && $method !== 'POST')
        @method($method)
    @endif

    <label class="field field-full">Titre de l'annonce
        <input type="text" name="title" maxlength="150" value="{{ $v('title') }}" required placeholder="Ex : Studio meublé près de l'école">
        @error('title') <span class="error">{{ $message }}</span> @enderror
    </label>

    <label class="field">Type de logement
        <select name="type" required>
            <option value="">Choisir…</option>
            @foreach ($types as $key => $label)
                <option value="{{ $key }}" @selected($v('type') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @error('type') <span class="error">{{ $message }}</span> @enderror
    </label>

    <label class="field">Loyer par mois (MAD)
        <input type="number" name="price" min="0" value="{{ $v('price') }}" required>
        @error('price') <span class="error">{{ $message }}</span> @enderror
    </label>

    <label class="field">Ville
        <select name="city" id="f-city" required>
            <option value="">Choisir…</option>
            @foreach ($cities as $c)
                <option value="{{ $c }}" @selected($v('city') === $c)>{{ $c }}</option>
            @endforeach
        </select>
        @error('city') <span class="error">{{ $message }}</span> @enderror
    </label>

    <label class="field">Établissement le plus proche
        <select name="establishment_id" id="f-est" required>
            <option value="">Choisir…</option>
            @foreach ($establishments->groupBy('city') as $city => $group)
                <optgroup label="{{ $city }}">
                    @foreach ($group as $e)
                        <option value="{{ $e->id }}" @selected((string) $v('establishment_id') === (string) $e->id)>{{ $e->name }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        @error('establishment_id') <span class="error">{{ $message }}</span> @enderror
    </label>

    <label class="field">Quartier
        <input type="text" name="neighborhood" maxlength="100" value="{{ $v('neighborhood') }}" required>
        @error('neighborhood') <span class="error">{{ $message }}</span> @enderror
    </label>

    <label class="field">Adresse (facultatif)
        <input type="text" name="address" maxlength="255" value="{{ $v('address') }}">
        @error('address') <span class="error">{{ $message }}</span> @enderror
    </label>

    <label class="field">Surface (m²)
        <input type="number" name="surface" min="1" value="{{ $v('surface') ?: '' }}">
        @error('surface') <span class="error">{{ $message }}</span> @enderror
    </label>

    <label class="field">Nombre de pièces
        <input type="number" name="rooms" min="1" value="{{ $v('rooms') ?: '' }}">
        @error('rooms') <span class="error">{{ $message }}</span> @enderror
    </label>

    <label class="field field-full">Description
        <textarea name="description" maxlength="2000" placeholder="Équipements, charges, règles de la maison…">{{ $v('description') }}</textarea>
        @error('description') <span class="error">{{ $message }}</span> @enderror
    </label>

    {{-- Affichage des images existantes (en mode modification uniquement) --}}
    @if (isset($listing) && isset($images) && $images->count() > 0)
        <div class="field field-full">
            <p style="margin-bottom: 0.5rem; font-weight: bold;">Photos actuelles :</p>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                @foreach ($images as $img)
                    <img src="{{ asset('storage/' . $img->image_path) }}" alt="Photo" style="width: 100px; height: 100px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd;">
                @endforeach
            </div>
        </div>
    @endif

    {{-- Champ d'ajout de photos (Style moderne) --}}
    <div class="field field-full" style="margin-top: 1rem; margin-bottom: 1rem;">
        <label style="display: block; font-weight: bold; margin-bottom: 0.5rem;">
            {{ isset($listing) ? 'Ajouter de nouvelles photos' : 'Photos de l\'immeuble / logement' }}
        </label>

        <div id="drop-zone" style="border: 2px dashed #cbd5e1; border-radius: 12px; padding: 2rem; text-align: center; background: #f8fafc; cursor: pointer; transition: all 0.2s;">
            <svg style="width: 40px; height: 40px; margin: 0 auto 1rem auto; color: #94a3b8;" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
            <p style="margin: 0; color: #475569; font-weight: 500;">Cliquez pour sélectionner vos images</p>
            <p style="margin: 0.25rem 0 0 0; color: #94a3b8; font-size: 0.85rem;">ou glissez-déposez-les ici (JPG, PNG, max 2Mo)</p>

            <input type="file" name="images[]" id="image-input" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" style="display: none;">
        </div>

        <div id="file-list" style="margin-top: 1rem; display: flex; gap: 10px; flex-wrap: wrap;"></div>

        @error('images.*') <span class="error" style="display:block; margin-top:0.5rem;">{{ $message }}</span> @enderror
    </div>

    <button type="submit" class="btn field-full">{{ $submit }}</button>
</form>

{{-- Script 1 : Gestion de la ville et de l'établissement --}}
<script>
    (function () {
        const ests = @json($establishments);
        const citySel = document.getElementById('f-city');
        const estSel = document.getElementById('f-est');
        const initial = @json((string) $v('establishment_id'));

        function fill(keep) {
            const city = citySel.value;
            const current = keep ? initial : '';
            estSel.innerHTML = '<option value="">Choisir…</option>';

            ests.filter(e => !city || e.city === city).forEach(e => {
                const o = document.createElement('option');
                o.value = e.id;
                o.textContent = city ? e.name : e.name + ' — ' + e.city;
                if (String(e.id) === current) o.selected = true;
                estSel.appendChild(o);
            });
        }

        citySel.addEventListener('change', () => fill(false));
        fill(true);
    })();
</script>

{{-- Script 2 : Sélection multiple, glisser-déposer et aperçu des photos --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dropZone = document.getElementById('drop-zone');
    const fileInput = document.getElementById('image-input');
    const fileList = document.getElementById('file-list');

    if (!dropZone || !fileInput || !fileList) return;

    // On conserve la sélection même si l'utilisateur ajoute des photos en plusieurs fois.
    let selectedFiles = [];

    dropZone.addEventListener('click', function (event) {
        if (event.target !== fileInput) fileInput.click();
    });

    dropZone.addEventListener('dragover', function (event) {
        event.preventDefault();
        dropZone.style.borderColor = '#1d493b';
        dropZone.style.background = '#edf7f1';
    });

    dropZone.addEventListener('dragleave', function () {
        dropZone.style.borderColor = '#cbd5e1';
        dropZone.style.background = '#f8fafc';
    });

    dropZone.addEventListener('drop', function (event) {
        event.preventDefault();
        resetDropZoneStyle();
        addFiles(Array.from(event.dataTransfer.files));
    });

    fileInput.addEventListener('change', function () {
        const newlySelected = Array.from(fileInput.files);
        // Réinitialise le champ avant de reconstruire la liste complète.
        fileInput.value = '';
        addFiles(newlySelected);
    });

    function resetDropZoneStyle() {
        dropZone.style.borderColor = '#cbd5e1';
        dropZone.style.background = '#f8fafc';
    }

    function addFiles(files) {
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const maxSize = 2 * 1024 * 1024;
        const maxFiles = 10;
        const errors = [];

        files.forEach(function (file) {
            if (!allowedTypes.includes(file.type)) {
                errors.push(file.name + ' : format non accepté.');
                return;
            }
            if (file.size > maxSize) {
                errors.push(file.name + ' : dépasse 2 Mo.');
                return;
            }
            if (selectedFiles.some(existing =>
                existing.name === file.name &&
                existing.size === file.size &&
                existing.lastModified === file.lastModified
            )) {
                return;
            }
            if (selectedFiles.length >= maxFiles) {
                errors.push('Vous pouvez sélectionner 10 photos maximum.');
                return;
            }
            selectedFiles.push(file);
        });

        syncInputFiles();
        renderPreviews();

        if (errors.length) {
            alert(errors.join('\n'));
        }
    }

    function syncInputFiles() {
        const transfer = new DataTransfer();
        selectedFiles.forEach(file => transfer.items.add(file));
        fileInput.files = transfer.files;
    }

    function renderPreviews() {
        fileList.innerHTML = '';

        selectedFiles.forEach(function (file, index) {
            const card = document.createElement('div');
            card.style.cssText = 'position:relative;width:110px;height:110px;border-radius:10px;overflow:hidden;border:1px solid #dbe3df;background:#fff;';

            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = file.name;
            img.style.cssText = 'width:100%;height:100%;object-fit:cover;';
            img.onload = () => URL.revokeObjectURL(img.src);

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.textContent = '×';
            remove.setAttribute('aria-label', 'Supprimer ' + file.name);
            remove.style.cssText = 'position:absolute;top:5px;right:5px;width:25px;height:25px;border:0;border-radius:50%;background:#173f32;color:white;font-size:19px;line-height:20px;cursor:pointer;';
            remove.addEventListener('click', function () {
                selectedFiles.splice(index, 1);
                syncInputFiles();
                renderPreviews();
            });

            const name = document.createElement('span');
            name.textContent = file.name;
            name.title = file.name;
            name.style.cssText = 'position:absolute;left:0;right:0;bottom:0;padding:3px 5px;background:rgba(0,0,0,.58);color:white;font-size:10px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;';

            card.appendChild(img);
            card.appendChild(remove);
            card.appendChild(name);
            fileList.appendChild(card);
        });

        const text = dropZone.querySelector('[data-upload-text]');
        if (text) {
            text.textContent = selectedFiles.length
                ? selectedFiles.length + ' photo(s) sélectionnée(s) — cliquez pour en ajouter'
                : 'Cliquez pour sélectionner vos images';
        }
    }

    // Marque le texte de la zone de dépôt sans modifier le SVG.
    const uploadText = dropZone.querySelector('p');
    if (uploadText) uploadText.setAttribute('data-upload-text', '');
});
</script>
