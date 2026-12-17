<?php

declare(strict_types=1);

namespace SpCompta\Repository;

use SpCompta\Entity\Depense;

final class DepenseRepository
{
    public function __construct(private string $table)
    {
    }

    public function save(Depense $depense): Depense
    {
        if ($depense->id() !== null) {
            return $this->update($depense);
        }

        return $this->insert($depense);
    }

    public function find(int $id): ?Depense
    {
        $row = $this->wpdb()->get_row(
            $this->wpdb()->prepare("SELECT * FROM {$this->table} WHERE id = %d", $id),
            ARRAY_A
        );

        if ($row === null) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function delete(int $id): bool
    {
        return (bool) $this->wpdb()->delete($this->table, ['id' => $id], ['%d']);
    }

    /**
     * @return Depense[]
     */
    public function forExercice(int $exerciceId): array
    {
        $rows = $this->wpdb()->get_results(
            $this->wpdb()->prepare(
                "SELECT * FROM {$this->table} WHERE exercice_id = %d ORDER BY date DESC",
                $exerciceId
            ),
            ARRAY_A
        );

        return array_map([$this, 'hydrate'], $rows);
    }

    /**
     * Depenses rattachees a un projet (voir Entity/Projet.md).
     *
     * @return Depense[]
     */
    public function forProjet(int $projetId): array
    {
        $rows = $this->wpdb()->get_results(
            $this->wpdb()->prepare(
                "SELECT * FROM {$this->table} WHERE projet_id = %d OR repartition LIKE %s ORDER BY date DESC",
                $projetId,
                '%' . $this->wpdb()->esc_like('"projet_id":' . $projetId . ',') . '%'
            ),
            ARRAY_A
        );

        // Une dépense répartie ne compte ici que pour sa part de CE projet.
        return array_values(array_filter(
            Depense::eclater(array_map([$this, 'hydrate'], $rows)),
            static fn (Depense $d): bool => $d->projetId() === $projetId
        ));
    }

    /**
     * Rattache d'un coup plusieurs depenses deja saisies a un projet (null =
     * les remettre en fonctionnement courant). Limite aux depenses de
     * l'exercice donne, pour ne jamais deplacer une ligne d'une autre saison.
     *
     * @param int[] $ids
     * @return int nombre de lignes modifiees
     */
    public function rattacherAuProjet(array $ids, ?int $projetId, int $exerciceId): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));

        if ($ids === []) {
            return 0;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '%d'));
        $valeur = $projetId === null ? 'NULL' : '%d';
        $args = $projetId === null ? [...$ids, $exerciceId] : [$projetId, ...$ids, $exerciceId];

        return (int) $this->wpdb()->query(
            $this->wpdb()->prepare(
                "UPDATE {$this->table} SET projet_id = {$valeur} WHERE id IN ({$placeholders}) AND exercice_id = %d AND repartition IS NULL",
                ...$args
            )
        );
    }

    /**
     * Remet en fonctionnement courant toutes les depenses d'un projet (a la
     * suppression du projet : les montants ne disparaissent jamais).
     */
    public function detacherDuProjet(int $projetId): int
    {
        $n = (int) $this->wpdb()->query(
            $this->wpdb()->prepare("UPDATE {$this->table} SET projet_id = NULL WHERE projet_id = %d", $projetId)
        );

        // Parts de dépenses réparties : elles passent en « sans projet », le montant reste.
        $rows = $this->wpdb()->get_results(
            $this->wpdb()->prepare(
                "SELECT * FROM {$this->table} WHERE repartition LIKE %s",
                '%' . $this->wpdb()->esc_like('"projet_id":' . $projetId . ',') . '%'
            ),
            ARRAY_A
        );
        foreach ($rows as $row) {
            $parts = array_map(
                static function (array $p) use ($projetId): array {
                    if ($p['projet_id'] === $projetId) {
                        $p['projet_id'] = null;
                    }

                    return $p;
                },
                $this->hydrate($row)->parts()
            );
            $this->wpdb()->update($this->table, ['repartition' => self::partsEnJson($parts)], ['id' => (int) $row['id']], ['%s'], ['%d']);
            $n++;
        }

        return $n;
    }

    private function insert(Depense $depense): Depense
    {
        $this->wpdb()->insert($this->table, $this->columns($depense), $this->formats());

        return $depense->withId((int) $this->wpdb()->insert_id);
    }

    private function update(Depense $depense): Depense
    {
        $this->wpdb()->update(
            $this->table,
            $this->columns($depense),
            ['id' => $depense->id()],
            $this->formats(),
            ['%d']
        );

        return $depense;
    }

    /**
     * @return array<string, mixed>
     */
    private function columns(Depense $depense): array
    {
        return [
            'exercice_id' => $depense->exerciceId(),
            'date' => $depense->date(),
            'montant' => $depense->montant(),
            'fournisseur_id' => $depense->fournisseurId(),
            'categorie' => $depense->categorie(),
            'sous_categorie' => $depense->sousCategorie(),
            'detail' => $depense->detail(),
            'mode_paiement' => $depense->modePaiement(),
            'justificatif' => $depense->justificatif(),
            'projet_id' => $depense->estRepartie() ? null : $depense->projetId(),
            'repartition' => self::partsEnJson($depense->parts()),
        ];
    }

    /**
     * @return string[]
     */
    private function formats(): array
    {
        return ['%d', '%s', '%f', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s'];
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Depense
    {
        return new Depense(
            (int) $row['id'],
            (int) $row['exercice_id'],
            $row['date'],
            (float) $row['montant'],
            $row['fournisseur_id'] !== null ? (int) $row['fournisseur_id'] : null,
            $row['categorie'],
            $row['detail'],
            $row['mode_paiement'],
            $row['justificatif'],
            (string) ($row['sous_categorie'] ?? ''),
            isset($row['projet_id']) && $row['projet_id'] !== null ? (int) $row['projet_id'] : null,
            self::partsDeJson($row['repartition'] ?? null)
        );
    }

    /**
     * Parts enregistrées en JSON, une clé projet_id en tête (forProjet() et
     * detacherDuProjet() cherchent la chaîne "projet_id":N,). Null si aucune part.
     *
     * @param array<int, array<string, mixed>> $parts
     */
    public static function partsEnJson(array $parts): ?string
    {
        if ($parts === []) {
            return null;
        }
        $propres = array_map(
            static fn (array $p): array => [
                'projet_id' => $p['projet_id'] ?? null,
                'categorie' => (string) ($p['categorie'] ?? ''),
                'sous_categorie' => (string) ($p['sous_categorie'] ?? ''),
                'montant' => round((float) ($p['montant'] ?? 0), 2),
            ],
            array_values($parts)
        );

        return (string) json_encode($propres, JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function partsDeJson(mixed $json): array
    {
        if (!is_string($json) || $json === '') {
            return [];
        }
        $parts = json_decode($json, true);

        return is_array($parts) ? $parts : [];
    }

    private function wpdb(): \wpdb
    {
        global $wpdb;

        return $wpdb;
    }
}
