<?php
/**
 * Fonctions utilitaires partagées par l'application.
 */

/**
 * Échappe une chaîne pour affichage HTML sécurisé.
 */
function h(?string $valeur): string
{
    return htmlspecialchars($valeur ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Formate un montant en Ariary avec séparateur de milliers.
 */
function formaterMontant($montant): string
{
    return number_format((float) $montant, 0, ',', '.') . ' Ar';
}

/**
 * Formate une date SQL (Y-m-d) en format lisible français (ex: 20 Mai 2023).
 */
function formaterDate(?string $dateSql): string
{
    if (!$dateSql) {
        return '';
    }
    $mois = [
        1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
        5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
        9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre',
    ];
    $ts = strtotime($dateSql);
    return date('j', $ts) . ' ' . $mois[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

/**
 * Convertit un nombre en toutes lettres (Ariary), utilisé pour la mention
 * "Arrêté par la présente facture à la somme de ..." sur la facture.
 */
function nombreEnLettres(int $nombre): string
{
    if ($nombre === 0) {
        return 'zéro';
    }

    $unites = ['', 'un', 'deux', 'trois', 'quatre', 'cinq', 'six', 'sept', 'huit', 'neuf'];
    $dix = ['dix', 'onze', 'douze', 'treize', 'quatorze', 'quinze', 'seize', 'dix-sept', 'dix-huit', 'dix-neuf'];
    $dizaines = ['', '', 'vingt', 'trente', 'quarante', 'cinquante', 'soixante', 'soixante-dix', 'quatre-vingt', 'quatre-vingt-dix'];

    $convertirCentaines = function (int $n) use ($unites, $dix, $dizaines): string {
        $resultat = '';

        $centaine = intdiv($n, 100);
        $reste = $n % 100;

        if ($centaine > 0) {
            $resultat .= ($centaine > 1 ? $unites[$centaine] . ' cent' : 'cent');
            if ($centaine > 1 && $reste === 0) {
                $resultat .= 's';
            }
            if ($reste > 0) {
                $resultat .= ' ';
            }
        }

        if ($reste > 0) {
            if ($reste < 10) {
                $resultat .= $unites[$reste];
            } elseif ($reste < 20) {
                $resultat .= $dix[$reste - 10];
            } else {
                $d = intdiv($reste, 10);
                $u = $reste % 10;
                if ($d === 7 || $d === 9) {
                    $resultat .= $dizaines[$d - 1] . '-' . $dix[$u + ($d === 7 ? 0 : 0)];
                    // soixante-dix / quatre-vingt-dix : base sur dix[]
                    $resultat = rtrim($resultat);
                    $resultat = $dizaines[$d - 1] . ($u > 0 ? '-' . $dix[$u] : '-dix');
                } else {
                    $resultat .= $dizaines[$d];
                    if ($u === 1 && $d !== 8) {
                        $resultat .= ' et un';
                    } elseif ($u > 0) {
                        $resultat .= ($d === 8 ? '-' : '-') . $unites[$u];
                    } elseif ($d === 8) {
                        $resultat .= 's';
                    }
                }
            }
        }

        return $resultat;
    };

    $tranches = [
        [1000000000, 'milliard'],
        [1000000, 'million'],
        [1000, 'mille'],
    ];

    $resultat = '';
    $reste = $nombre;

    foreach ($tranches as [$valeur, $mot]) {
        $qte = intdiv($reste, $valeur);
        if ($qte > 0) {
            if ($valeur === 1000 && $qte === 1) {
                $resultat .= 'mille ';
            } else {
                $resultat .= $convertirCentaines($qte) . ' ' . $mot . ($qte > 1 && $mot !== 'mille' ? 's' : '') . ' ';
            }
            $reste %= $valeur;
        }
    }

    if ($reste > 0 || $resultat === '') {
        $resultat .= $convertirCentaines($reste);
    }

    return trim(preg_replace('/\s+/', ' ', $resultat));
}

/**
 * Redirige vers une autre page et arrête l'exécution.
 */
function redirigerVers(string $url): void
{
    header("Location: $url");
    exit;
}
