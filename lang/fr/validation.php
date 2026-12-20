<?php

/*
|--------------------------------------------------------------------------
| French validation messages
|--------------------------------------------------------------------------
|
| Only the rules MediFlow uses today. A rule missing here falls back
| to English (fallback_locale in config/app.php): add its line when
| a new rule is used.
|
*/

return [
    'after'         => 'Le champ :attribute doit être postérieur à :date.',
    'date_format'   => 'Le champ :attribute doit respecter le format :format.',
    'email'         => 'Le champ :attribute doit être une adresse e-mail valide.',
    'in'            => 'La valeur du champ :attribute est invalide.',
    'integer'       => 'Le champ :attribute doit être un nombre entier.',
    'max'           => [
        'numeric' => 'Le champ :attribute ne doit pas être supérieur à :max.',
        'string'  => 'Le champ :attribute ne doit pas dépasser :max caractères.',
    ],
    'min'           => [
        'numeric' => 'Le champ :attribute doit être au moins égal à :min.',
        'string'  => 'Le champ :attribute doit contenir au moins :min caractères.',
    ],
    'prohibited'    => 'Le champ :attribute est interdit.',
    'required'      => 'Le champ :attribute est obligatoire.',
    'required_with' => 'Le champ :attribute est obligatoire lorsque :values est présent.',
    'string'        => 'Le champ :attribute doit être une chaîne de caractères.',

    'attributes' => [
        'name'                        => 'nom',
        'city'                        => 'ville',
        'address'                     => 'adresse',
        'phone_number'                => 'numéro de téléphone',
        'email'                       => 'adresse e-mail',
        'password'                    => 'mot de passe',
        'operating_hours_start'       => "heure d'ouverture",
        'operating_hours_end'         => 'heure de fermeture',
        'min_receptionists_per_shift' => 'nombre minimum de réceptionnistes par équipe',
        'min_nurses_per_shift'        => "nombre minimum d'infirmiers par équipe",
        'min_doctors_per_shift'       => 'nombre minimum de médecins par équipe',
        'status'                      => 'statut',
        'tenant_id'                   => 'groupe de cliniques',
    ],
];