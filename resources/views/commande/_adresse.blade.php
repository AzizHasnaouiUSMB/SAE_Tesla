{{-- Champs d'une adresse du formulaire de commande.
     $role : « livraison » ou « facturation » ; $requis : attribut mis sur les champs obligatoires --}}
@foreach ($champsAdresse as [$nom, $libelle, $max, $obligatoire])
    <div class="commande-champ">
        <label for="{{ $role }}-{{ $nom }}">{{ $libelle }}</label>
        <input type="text" id="{{ $role }}-{{ $nom }}" name="{{ $role }}[{{ $nom }}]" value="{{ old($role . '.' . $nom) }}" maxlength="{{ $max }}"
               @if ($role === 'livraison' && $nom === 'ligne1') placeholder="Saisissez l'adresse de livraison" @endif
               {{ $obligatoire ? $requis : '' }}>
        @error($role . '.' . $nom) <span class="commande-erreur">{{ $message }}</span> @enderror
    </div>
@endforeach
<div class="commande-champ">
    <label for="{{ $role }}-idpays">Pays</label>
    <select id="{{ $role }}-idpays" name="{{ $role }}[idpays]">
        @foreach ($pays as $p)
            <option value="{{ $p->idpays }}" @selected(old($role . '.idpays') == $p->idpays)>{{ $p->nompays }}</option>
        @endforeach
    </select>
    @error($role . '.idpays') <span class="commande-erreur">{{ $message }}</span> @enderror
</div>
