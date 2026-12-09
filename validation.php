<?php
/**
 * Validation côté serveur des formulaires.
 * Chaque fonction renvoie [données nettoyées, erreurs par champ].
 */

function valider_collecte(array $in): array
{
    $erreurs = [];

    // Date : accepte le format du champ datetime-local et le format SQL.
    $brute = trim((string) ($in['date_collecte'] ?? ''));
    $date  = null;
    foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $format) {
        $d = DateTime::createFromFormat($format, $brute);
        if ($d && $d->format($format) === $brute) {
            $date = $d;
            break;
        }
    }
    if (!$date || (int) $date->format('Y') < 2000 || (int) $date->format('Y') > 2100) {
        $erreurs['date_collecte'] = 'Choisissez une date et une heure valides.';
    }

    $adresse = trim((string) ($in['adresse'] ?? ''));
    if (mb_strlen($adresse) < 5 || mb_strlen($adresse) > 255) {
        $erreurs['adresse'] = 'L\'adresse doit contenir entre 5 et 255 caractères.';
    }

    $type = trim((string) ($in['type_dechet'] ?? ''));
    if (!in_array($type, TYPES_DECHET, true)) {
        $erreurs['type_dechet'] = 'Choisissez un type de déchet dans la liste.';
    }

    $quantite = str_replace(',', '.', trim((string) ($in['quantite'] ?? '')));
    if (!is_numeric($quantite) || (float) $quantite <= 0 || (float) $quantite > 999999) {
        $erreurs['quantite'] = 'La quantité doit être un nombre supérieur à 0 (en kg).';
    }

    $description = trim((string) ($in['description'] ?? ''));
    if (mb_strlen($description) > 2000) {
        $erreurs['description'] = 'La description ne peut pas dépasser 2000 caractères.';
    }

    return [[
        'date_collecte' => $date ? $date->format('Y-m-d H:i:s') : $brute,
        'adresse'       => $adresse,
        'type_dechet'   => $type,
        'quantite'      => is_numeric($quantite) ? number_format((float) $quantite, 2, '.', '') : $quantite,
        'description'   => $description,
    ], $erreurs];
}

function valider_vehicule(array $in): array
{
    $erreurs = [];

    // Matricule : espaces normalisés, majuscules.
    $matricule = mb_strtoupper(preg_replace('/\s+/', ' ', trim((string) ($in['matricule'] ?? ''))));
    if (!preg_match('/^[\p{L}0-9 \-]{3,20}$/u', $matricule)) {
        $erreurs['matricule'] = '3 à 20 caractères : lettres, chiffres, espaces ou tirets (ex. 210 TUN 1458).';
    }

    $type = trim((string) ($in['type_vehicule'] ?? ''));
    if (!in_array($type, TYPES_VEHICULE, true)) {
        $erreurs['type_vehicule'] = 'Choisissez un type de véhicule dans la liste.';
    }

    $modele = trim((string) ($in['modele'] ?? ''));
    if (mb_strlen($modele) < 2 || mb_strlen($modele) > 100) {
        $erreurs['modele'] = 'Le modèle doit contenir entre 2 et 100 caractères.';
    }

    $capacite = str_replace(',', '.', trim((string) ($in['capacite'] ?? '')));
    if (!is_numeric($capacite) || (float) $capacite <= 0 || (float) $capacite > 100000) {
        $erreurs['capacite'] = 'La capacité doit être un nombre entre 0 et 100 000 kg.';
    }

    $statut = trim((string) ($in['statut'] ?? 'Disponible'));
    if (!in_array($statut, STATUTS_VEHICULE, true)) {
        $erreurs['statut'] = 'Statut invalide.';
    }

    return [[
        'matricule'     => $matricule,
        'type_vehicule' => $type,
        'modele'        => $modele,
        'capacite'      => is_numeric($capacite) ? number_format((float) $capacite, 2, '.', '') : $capacite,
        'statut'        => $statut,
    ], $erreurs];
}
