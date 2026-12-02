<?php

namespace Global;

use Core\ConfigAPI;

class Global_EntrepriseApi
{
    private const API_DINUM_SEARCH = 'https://recherche-entreprises.api.gouv.fr/search';
    private const API_INPI_RATIOS  = 'https://data.economie.gouv.fr/api/explore/v2.1/catalog/datasets/ratios_inpi_bce/records';
    private const API_BODACC       = 'https://bodacc-datadila.opendatasoft.com/api/explore/v2.1/catalog/datasets/annonces-commerciales/records';

    /**
     * Exécute une requête GET via Core\ConfigAPI et retourne un tableau propre.
     */
    public static function fetchJson(string $url, int $timeout = 12): array
    {
        $response = ConfigAPI::sendGet($url, [], $timeout);

        if (!is_array($response) || isset($response['error'])) {
            return [];
        }

        return $response;
    }

    /**
     * Interroge l'API Recherche d'Entreprises (DINUM).
     */
    public static function searchEntreprise(array $queryParams): array
    {
        $url = self::API_DINUM_SEARCH . '?' . http_build_query($queryParams);
        return self::fetchJson($url, 10);
    }

    /**
     * Recherche une entreprise exacte par SIREN ou SIRET.
     */
    public static function findByCode(string $siretOrSiren): ?array
    {
        $clean = Global_StringInteract::onlyDigits($siretOrSiren);
        if ($clean === '') {
            return null;
        }

        $apiData = self::searchEntreprise(['q' => $clean, 'per_page' => 5]);
        if (empty($apiData['results'])) {
            return null;
        }

        $targetSiren = strlen($clean) >= 9 ? substr($clean, 0, 9) : $clean;
        foreach ($apiData['results'] as $candidate) {
            if (($candidate['siren'] ?? '') === $targetSiren) {
                return $candidate;
            }
        }

        return $apiData['results'][0];
    }

    /**
     * Recherche intelligente multi-critères : SIRET, SIREN, n° TVA FR, nom ou adresse.
     */
    public static function searchCompaniesSmart(string $rawQuery, int $limit = 15): array
    {
        $query = trim($rawQuery);
        if ($query === '') {
            return [];
        }

        // Détection d'un numéro de TVA intracommunautaire français (ex: FR32828030742)
        $compact = strtoupper(preg_replace('/\s+/', '', $query));
        if (preg_match('/^FR[0-9A-Z]{2}(\d{9})$/', $compact, $m)) {
            $query = $m[1];
        } else {
            $digits = Global_StringInteract::onlyDigits($query);
            // Si la saisie est uniquement numérique (SIREN 9 ou SIRET 14)
            if ($digits !== '' && strlen($digits) === strlen($compact) && (strlen($digits) === 9 || strlen($digits) === 14)) {
                $query = $digits;
            }
        }

        $apiData = self::searchEntreprise([
            'q'        => $query,
            'per_page' => max(1, min(25, $limit)),
        ]);

        $results = [];
        foreach (($apiData['results'] ?? []) as $company) {
            $siren = (string)($company['siren'] ?? '');
            if ($siren === '') {
                continue;
            }
            $siege = $company['siege'] ?? [];
            $adresse = trim((string)($siege['adresse'] ?? ''));
            if ($adresse === '') {
                $adresse = trim(implode(' ', array_filter([
                    $siege['numero_voie'] ?? '',
                    $siege['type_voie'] ?? '',
                    $siege['libelle_voie'] ?? '',
                ])));
            }

            $results[] = [
                'siren'                => $siren,
                'siret'                => (string)($siege['siret'] ?? ($siren . '00000')),
                'name'                 => (string)($company['nom_complet'] ?? $company['nom_raison_sociale'] ?? $siren),
                'vat_number'           => !empty($company['tva'][0]) ? (string)$company['tva'][0] : self::computeFrenchVat($siren),
                'legal_type_id'        => self::mapNatureJuridiqueToTypeId((string)($company['nature_juridique'] ?? ''), 5),
                'nature_juridique'     => (string)($company['nature_juridique'] ?? ''),
                'adresse'              => $adresse,
                'code_postal'          => (string)($siege['code_postal'] ?? ''),
                'ville'                => (string)($siege['libelle_commune'] ?? ''),
                'etat_administratif'   => (string)($company['etat_administratif'] ?? 'A'),
                'activite_principale'  => (string)($company['activite_principale'] ?? ''),
                'nb_etablissements'    => (int)($company['nombre_etablissements'] ?? 1),
            ];
        }

        return $results;
    }

    /**
     * Calcule le numéro de TVA intracommunautaire français à partir du SIREN.
     */
    public static function computeFrenchVat(string $siren): string
    {
        if (strlen($siren) !== 9 || !ctype_digit($siren)) {
            return '';
        }
        $key = (12 + 3 * ((int)$siren % 97)) % 97;
        return sprintf('FR%02d%s', $key, $siren);
    }

    /**
     * Mappe le code nature juridique INSEE vers l'ID de forme juridique en base.
     */
    public static function mapNatureJuridiqueToTypeId(string $natureJuridique, int $fallback = 5): int
    {
        $code = (int)$natureJuridique;
        if ($code === 1000) return 2; // EI
        if ($code === 5498) return 3; // EURL
        if ($code >= 5410 && $code <= 5499) return 4; // SARL
        if ($code === 5710) return 5; // SAS
        if ($code === 5720) return 6; // SASU
        if ($code >= 5505 && $code <= 5599) return 7; // SA
        if ($code >= 5605 && $code <= 5699) return 8; // SCA
        if ($code >= 5306 && $code <= 5399) return 9; // SCS
        if ($code >= 5202 && $code <= 5203) return 10; // SNC
        if ($code >= 6540 && $code <= 6544) return 11; // SCM
        if ($code >= 6551 && $code <= 6599) return 12; // SCP
        if ($code === 5800 || ($code >= 6210 && $code <= 6220)) return 16; // GIE
        return $fallback > 0 ? $fallback : 5;
    }

    /**
     * Décode la tranche d'effectif salarié INSEE en libellé lisible et estimation numérique.
     */
    public static function mapTrancheEffectif(string $code): array
    {
        $map = [
            'NN' => ['label' => 'Non employeur', 'estimate' => 0],
            '00' => ['label' => '0 salarié', 'estimate' => 0],
            '01' => ['label' => '1 ou 2 salariés', 'estimate' => 2],
            '02' => ['label' => '3 à 5 salariés', 'estimate' => 4],
            '03' => ['label' => '6 à 9 salariés', 'estimate' => 8],
            '11' => ['label' => '10 à 19 salariés', 'estimate' => 15],
            '12' => ['label' => '20 à 49 salariés', 'estimate' => 35],
            '21' => ['label' => '50 à 99 salariés', 'estimate' => 75],
            '22' => ['label' => '100 à 199 salariés', 'estimate' => 150],
            '31' => ['label' => '200 à 249 salariés', 'estimate' => 225],
            '32' => ['label' => '250 à 499 salariés', 'estimate' => 375],
            '41' => ['label' => '500 à 999 salariés', 'estimate' => 750],
            '42' => ['label' => '1 000 à 1 999 salariés', 'estimate' => 1500],
            '51' => ['label' => '2 000 à 4 999 salariés', 'estimate' => 3500],
            '52' => ['label' => '5 000 à 9 999 salariés', 'estimate' => 7500],
            '53' => ['label' => '10 000 salariés et plus', 'estimate' => 10000],
        ];
        return $map[$code] ?? ['label' => '-', 'estimate' => null];
    }

    /**
     * Construit le profil financier, effectifs, établissements et actionnaires complet.
     */
    public static function buildFinancialProfile(string $siren, array $company, array $dirigeants = []): array
    {
        $complements = $company['complements'] ?? [];
        $siege       = $company['siege'] ?? [];
        $govFinances = $company['finances'] ?? [];

        // 1. Bilans de base (DINUM)
        $bilansByYear = [];
        if (is_array($govFinances)) {
            foreach ($govFinances as $year => $vals) {
                $bilansByYear[(string)$year] = [
                    'exercice'             => (string)$year,
                    'date_cloture'         => $year . '-12-31',
                    'type_bilan'           => 'Public (DINUM)',
                    'chiffre_affaires'     => $vals['ca'] ?? null,
                    'resultat_net'         => $vals['resultat_net'] ?? null,
                    'marge_brute'          => null,
                    'ebe'                  => null,
                    'ebit'                 => null,
                    'effectif'             => null,
                    'taux_endettement'     => null,
                    'ratio_liquidite'      => null,
                    'autonomie_financiere' => null,
                    'ratio_vetuste'        => null,
                    'caf_sur_ca'           => null,
                ];
            }
        }

        // 2. Ratios détaillés BCE / INPI
        $ratiosUrl = self::API_INPI_RATIOS . '?' . http_build_query([
                'where'    => 'siren="' . addslashes($siren) . '"',
                'order_by' => 'date_cloture_exercice DESC',
                'limit'    => 20,
            ]);
        $ratiosData = self::fetchJson($ratiosUrl);
        foreach (($ratiosData['results'] ?? []) as $row) {
            $cloture  = (string)($row['date_cloture_exercice'] ?? '');
            $year     = substr($cloture, 0, 4) ?: (string)count($bilansByYear);
            $existing = $bilansByYear[$year] ?? [];

            $bilansByYear[$year] = [
                'exercice'             => $year,
                'date_cloture'         => $cloture ?: ($existing['date_cloture'] ?? ''),
                'type_bilan'           => (string)($row['type_bilan'] ?? $existing['type_bilan'] ?? ''),
                'chiffre_affaires'     => $row['Chiffre_d_affaires'] ?? $row['chiffre_d_affaires'] ?? ($existing['chiffre_affaires'] ?? null),
                'marge_brute'          => $row['Marge_brute'] ?? $row['marge_brute'] ?? null,
                'ebe'                  => $row['EBE'] ?? $row['ebe'] ?? null,
                'ebit'                 => $row['EBIT'] ?? $row['ebit'] ?? null,
                'resultat_net'         => $row['Resultat_net'] ?? $row['resultat_net'] ?? ($existing['resultat_net'] ?? null),
                'effectif'             => $row['Effectif'] ?? $row['effectif'] ?? ($existing['effectif'] ?? null),
                'taux_endettement'     => $row['Taux_d_endettement'] ?? $row['taux_d_endettement'] ?? null,
                'ratio_liquidite'      => $row['Ratio_de_liquidite'] ?? $row['ratio_de_liquidite'] ?? null,
                'autonomie_financiere' => $row['Autonomie_financiere'] ?? $row['autonomie_financiere'] ?? null,
                'ratio_vetuste'        => $row['Ratio_de_vetuste'] ?? $row['ratio_de_vetuste'] ?? null,
                'caf_sur_ca'           => $row['Capacite_d_autofinancement'] ?? $row['capacite_d_autofinancement'] ?? null,
            ];
        }
        krsort($bilansByYear);

        // 3. Capital social, annonces BODACC & actionnaires/associés publiés
        $bodaccUrl = self::API_BODACC . '?' . http_build_query([
                'where'    => 'registre like "' . addslashes($siren) . '%"',
                'order_by' => 'dateparution DESC',
                'limit'    => 25,
            ]);
        $bodaccData            = self::fetchJson($bodaccUrl);
        $capitalSocial         = null;
        $capitalDevise         = 'EUR';
        $proceduresCollectives = [];
        $depotsComptes         = [];
        $actionnairesMap       = [];

        foreach (($bodaccData['results'] ?? []) as $annonce) {
            $famille      = (string)($annonce['familleavis_lib'] ?? $annonce['familleavis'] ?? '');
            $dateParution = (string)($annonce['dateparution'] ?? '');

            if (!empty($annonce['listepersonnes'])) {
                $lp = is_string($annonce['listepersonnes'])
                    ? Global_StringInteract::decodeJsonArray($annonce['listepersonnes'])
                    : $annonce['listepersonnes'];

                if (is_array($lp) && !empty($lp)) {
                    if ($capitalSocial === null) {
                        $montant = $lp['personne']['capital']['montantCapital'] ?? null;
                        if ($montant !== null && $montant !== '') {
                            $capitalSocial = (float)$montant;
                            $capitalDevise = (string)($lp['personne']['capital']['devise'] ?? 'EUR');
                        }
                    }
                    self::extractActionnairesFromBodacc($lp, $actionnairesMap);
                }
            }

            if (stripos($famille, 'collective') !== false) {
                $proceduresCollectives[] = [
                    'date'     => $dateParution,
                    'famille'  => $famille,
                    'tribunal' => (string)($annonce['tribunal'] ?? ''),
                ];
            } elseif (stripos($famille, 'comptes') !== false) {
                $depotsComptes[] = [
                    'date'            => $dateParution,
                    'numero_parution' => (string)($annonce['numeroparution'] ?? ''),
                ];
            }
        }

        // 4. Historique des effectifs salariés
        $trancheCode   = (string)($company['tranche_effectif_salarie'] ?? $siege['tranche_effectif_salarie'] ?? '');
        $anneeEffectif = (string)($company['annee_tranche_effectif_salarie'] ?? $siege['annee_tranche_effectif_salarie'] ?? '');
        $trancheInfo   = self::mapTrancheEffectif($trancheCode);

        $effectifsHistorique = [];
        foreach ($bilansByYear as $yr => $b) {
            if ($b['effectif'] !== null && $b['effectif'] !== '') {
                $effectifsHistorique[$yr] = ['annee' => (string)$yr, 'effectif' => (int)$b['effectif']];
            }
        }
        if ($anneeEffectif !== '' && $trancheInfo['estimate'] !== null && !isset($effectifsHistorique[$anneeEffectif])) {
            $effectifsHistorique[$anneeEffectif] = [
                'annee'    => $anneeEffectif,
                'effectif' => $trancheInfo['estimate'],
            ];
        }
        ksort($effectifsHistorique);

        // 5. Établissements
        $etablissements = self::extractEtablissements($company, $siege);

        return [
            'capital_social'                => $capitalSocial,
            'capital_devise'                => $capitalDevise,
            'categorie_entreprise'          => (string)($company['categorie_entreprise'] ?? ''),
            'tranche_effectif_salarie'      => $trancheCode,
            'effectif'                      => $trancheInfo['label'],
            'annee_effectif'                => $anneeEffectif,
            'effectifs_historique'          => array_values($effectifsHistorique),
            'activite_principale'           => (string)($company['activite_principale'] ?? ''),
            'nature_juridique'              => (string)($company['nature_juridique'] ?? ''),
            'etat_administratif'            => (string)($company['etat_administratif'] ?? 'Actif'),
            'date_creation'                 => (string)($company['date_creation'] ?? ''),
            'nombre_etablissements'         => (int)($company['nombre_etablissements'] ?? count($etablissements)),
            'nombre_etablissements_ouverts' => (int)($company['nombre_etablissements_ouverts'] ?? 0),
            'idcc'                          => $siege['liste_idcc'] ?? ($complements['liste_idcc'] ?? []),
            'labels'                        => [
                'ess'                 => !empty($complements['est_ess']),
                'rge'                 => !empty($complements['est_rge']),
                'qualiopi'            => !empty($complements['est_qualiopi']),
                'societe_mission'     => !empty($complements['est_societe_mission']),
                'organisme_formation' => !empty($complements['est_organisme_formation']),
            ],
            'dirigeants'                    => $dirigeants,
            'actionnaires'                  => array_values($actionnairesMap),
            'etablissements'                => $etablissements,
            'bilans'                        => array_values($bilansByYear),
            'depots_comptes_bodacc'         => array_slice($depotsComptes, 0, 5),
            'procedures_collectives'        => $proceduresCollectives,
        ];
    }

    public static function extractEtablissements(array $company, array $siege): array
    {
        $list       = [];
        $seenSirets = [];
        $rawList    = [];

        if (!empty($siege)) {
            $siege['est_siege'] = true;
            $rawList[] = $siege;
        }
        foreach (($company['matching_etablissements'] ?? []) as $etab) {
            $rawList[] = $etab;
        }

        foreach ($rawList as $e) {
            $siret = (string)($e['siret'] ?? '');
            if ($siret === '' || isset($seenSirets[$siret])) {
                continue;
            }
            $seenSirets[$siret] = true;

            $adresse = trim((string)($e['adresse'] ?? ''));
            if ($adresse === '') {
                $adresse = trim(implode(' ', array_filter([
                    $e['numero_voie'] ?? '',
                    $e['type_voie'] ?? '',
                    $e['libelle_voie'] ?? '',
                ])));
            }

            $list[] = [
                'siret'              => $siret,
                'adresse'            => $adresse,
                'code_postal'        => (string)($e['code_postal'] ?? ''),
                'ville'              => (string)($e['libelle_commune'] ?? ''),
                'est_siege'          => !empty($e['est_siege']),
                'etat_administratif' => (string)($e['etat_administratif'] ?? 'A'),
            ];
        }

        return $list;
    }

    private static function extractActionnairesFromBodacc(array $lp, array &$actionnairesMap): void
    {
        $personnes = [];
        if (isset($lp['personne'])) {
            $personnes = isset($lp['personne'][0]) ? $lp['personne'] : [$lp['personne']];
        }

        foreach ($personnes as $p) {
            if (!is_array($p)) {
                continue;
            }
            $qualite = trim((string)($p['qualite'] ?? $p['administration'] ?? ''));
            if ($qualite === '' || !preg_match('/associ|actionnaire|commanditaire/i', $qualite)) {
                continue;
            }

            $denomination = trim((string)($p['denomination'] ?? ''));
            if ($denomination !== '') {
                $key = 'pm_' . mb_strtolower($denomination);
                if (!isset($actionnairesMap[$key])) {
                    $actionnairesMap[$key] = [
                        'type'         => 'personne morale',
                        'denomination' => $denomination,
                        'siren'        => Global_StringInteract::onlyDigits((string)($p['numeroImmatriculation']['numeroIdentification'] ?? '')),
                        'qualite'      => $qualite,
                    ];
                }
            } else {
                $nom    = trim((string)($p['nom'] ?? ''));
                $prenom = trim((string)($p['prenom'] ?? $p['prenoms'] ?? ''));
                if ($nom !== '' || $prenom !== '') {
                    $key = 'pp_' . mb_strtolower($nom . '_' . $prenom);
                    if (!isset($actionnairesMap[$key])) {
                        $actionnairesMap[$key] = [
                            'type'        => 'personne physique',
                            'prenom'      => $prenom,
                            'nom'         => $nom,
                            'nationalite' => (string)($p['nationalite'] ?? ''),
                            'qualite'     => $qualite,
                        ];
                    }
                }
            }
        }
    }
}