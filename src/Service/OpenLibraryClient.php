<?php
namespace App\Service;

use App\Exception\RegleMetierException;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Client minimal de l'API Open Library (gratuite, sans clé). Une seule requête pour tout un lot. */
class OpenLibraryClient
{
    public function __construct(private HttpClientInterface $http)
    {
    }

    /**
     * @param string[] $isbns ISBN normalisés et valides
     * @return array<string, array{titre: ?string, auteurs: string[], editeur: ?string, annee: ?int, couverture: ?string}|null>
     */
    public function fetchMany(array $isbns): array
    {
        if ($isbns === []) {
            return [];
        }
        try {
            $reponse = $this->http->request('GET', 'https://openlibrary.org/api/books', [
                'query' => [
                    'bibkeys' => implode(',', array_map(static fn (string $i) => 'ISBN:'.$i, $isbns)),
                    'format' => 'json',
                    'jscmd' => 'data',
                ],
                'timeout' => 8,
                'max_duration' => 15,
                'headers' => ['User-Agent' => 'MediathequePFE/1.0 (projet pedagogique)'],
            ]);
            $data = $reponse->toArray();
        } catch (ExceptionInterface $e) {
            throw new RegleMetierException('Open Library est indisponible. Réessayez plus tard ou saisissez la fiche manuellement dans le back-office.');
        }

        $resultat = [];
        foreach ($isbns as $isbn) {
            $fiche = $data['ISBN:'.$isbn] ?? null;
            if (!is_array($fiche)) {
                $resultat[$isbn] = null;
                continue;
            }
            $date = (string) ($fiche['publish_date'] ?? '');
            $couverture = $fiche['cover']['medium'] ?? $fiche['cover']['large'] ?? null;
            $resultat[$isbn] = [
                'titre' => isset($fiche['title']) ? (string) $fiche['title'] : null,
                'auteurs' => array_values(array_filter(array_map(
                    static fn ($a) => is_array($a) ? trim((string) ($a['name'] ?? '')) : '',
                    is_array($fiche['authors'] ?? null) ? $fiche['authors'] : []
                ))),
                'editeur' => isset($fiche['publishers'][0]['name']) ? (string) $fiche['publishers'][0]['name'] : null,
                'annee' => preg_match('/\b(1[5-9]\d{2}|20\d{2})\b/', $date, $m) ? (int) $m[1] : null,
                // on ne garde qu'une URL https (jamais d'autre schéma venu de l'extérieur)
                'couverture' => is_string($couverture) && str_starts_with($couverture, 'https://') ? mb_substr($couverture, 0, 500) : null,
            ];
        }

        return $resultat;
    }
}