<?php
namespace App\Service;

final class Isbn
{
    public static function normaliser(string $saisie): string
    {
        return strtoupper((string) preg_replace('/[\s-]+/', '', $saisie));
    }

    /** Valide un ISBN-10 ou ISBN-13 (déjà normalisé) avec sa clé de contrôle. */
    public static function valide(string $isbn): bool
    {
        if (preg_match('/^\d{9}[\dX]$/', $isbn)) {
            $somme = 0;
            foreach (str_split($isbn) as $i => $c) {
                $somme += ($c === 'X' ? 10 : (int) $c) * (10 - $i);
            }

            return $somme % 11 === 0;
        }
        if (preg_match('/^97[89]\d{10}$/', $isbn)) {
            $somme = 0;
            foreach (str_split($isbn) as $i => $c) {
                $somme += (int) $c * ($i % 2 === 0 ? 1 : 3);
            }

            return $somme % 10 === 0;
        }

        return false;
    }
}