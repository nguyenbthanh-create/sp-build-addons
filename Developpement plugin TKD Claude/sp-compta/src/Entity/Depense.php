<?php

declare(strict_types=1);

namespace SpCompta\Entity;

final class Depense
{
    public function __construct(
        private ?int $id,
        private int $exerciceId,
        private string $date,
        private float $montant,
        private ?int $fournisseurId = null,
        private string $categorie = '',
        private ?string $detail = null,
        private string $modePaiement = '',
        private string $justificatif = '',
        private string $sousCategorie = '',
        private ?int $projetId = null,
        private array $parts = [],
        private ?float $montantTotal = null
    ) {
        $this->parts = self::partsPropres($parts);
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function exerciceId(): int
    {
        return $this->exerciceId;
    }

    public function date(): string
    {
        return $this->date;
    }

    public function montant(): float
    {
        return $this->montant;
    }

    public function fournisseurId(): ?int
    {
        return $this->fournisseurId;
    }

    public function categorie(): string
    {
        return $this->categorie;
    }

    public function sousCategorie(): string
    {
        return $this->sousCategorie;
    }

    public function detail(): ?string
    {
        return $this->detail;
    }

    public function modePaiement(): string
    {
        return $this->modePaiement;
    }

    public function justificatif(): string
    {
        return $this->justificatif;
    }

    /**
     * Projet de la saison auquel la depense est rattachee (null =
     * fonctionnement courant), voir Entity/Projet.md.
     */
    public function projetId(): ?int
    {
        return $this->projetId;
    }

    public function withId(int $id): self
    {
        return new self(
            $id,
            $this->exerciceId,
            $this->date,
            $this->montant,
            $this->fournisseurId,
            $this->categorie,
            $this->detail,
            $this->modePaiement,
            $this->justificatif,
            $this->sousCategorie,
            $this->projetId,
            $this->parts,
            $this->montantTotal
        );
    }

    // ── Répartition entre plusieurs projets (17/12/2026, voir Depense.md) ──

    /**
     * Parts saisies : chacune a un projet (null = fonctionnement courant), une
     * catégorie et un montant. Le reste (montant − somme des parts) est une part
     * « sans projet » dans la catégorie de la dépense.
     *
     * @return array<int, array{projet_id: ?int, categorie: string, sous_categorie: string, montant: float}>
     */
    public function parts(): array
    {
        return $this->parts;
    }

    public function estRepartie(): bool
    {
        return $this->parts !== [];
    }

    /** Vrai pour une part produite par eclater() (ce n'est pas une ligne en base). */
    public function estUnePart(): bool
    {
        return $this->montantTotal !== null;
    }

    /** Montant du ticket entier quand cet objet est une part, sinon le montant. */
    public function montantTotal(): float
    {
        return $this->montantTotal ?? $this->montant;
    }

    public function sommeDesParts(): float
    {
        return round(array_sum(array_column($this->parts, 'montant')), 2);
    }

    /** Ce qui reste en fonctionnement courant, dans la catégorie de la dépense. */
    public function reste(): float
    {
        return $this->estRepartie() ? max(0.0, round($this->montant - $this->sommeDesParts(), 2)) : 0.0;
    }

    /**
     * Remplace chaque dépense répartie par ses parts, plus le reste s'il y en a.
     * Ce sont ces lignes que comptent les bilans de projets, les catégories du
     * solde, le rapport d'AG et l'export CSV. Une dépense non répartie est rendue
     * telle quelle. La somme des montants ne change jamais.
     *
     * @param iterable<Depense> $depenses
     * @return Depense[]
     */
    public static function eclater(iterable $depenses): array
    {
        $out = [];
        foreach ($depenses as $d) {
            if (!$d->estRepartie() || $d->estUnePart()) {
                $out[] = $d;
                continue;
            }
            foreach ($d->parts as $p) {
                $out[] = $d->part($p['projet_id'], $p['categorie'], $p['sous_categorie'], $p['montant']);
            }
            if ($d->reste() > 0.0) {
                $out[] = $d->part(null, $d->categorie, $d->sousCategorie, $d->reste());
            }
        }

        return $out;
    }

    private function part(?int $projetId, string $categorie, string $sousCategorie, float $montant): self
    {
        $propre = $categorie !== '';

        return new self(
            $this->id,
            $this->exerciceId,
            $this->date,
            $montant,
            $this->fournisseurId,
            $propre ? $categorie : $this->categorie,
            $this->detail,
            $this->modePaiement,
            $this->justificatif,
            $propre ? $sousCategorie : $this->sousCategorie,
            $projetId,
            [],
            $this->montant
        );
    }

    /**
     * @param array<int, mixed> $parts
     * @return array<int, array{projet_id: ?int, categorie: string, sous_categorie: string, montant: float}>
     */
    private static function partsPropres(array $parts): array
    {
        $out = [];
        foreach ($parts as $p) {
            if (!is_array($p)) {
                continue;
            }
            $montant = round((float) ($p['montant'] ?? 0), 2);
            if ($montant <= 0.0) {
                continue;
            }
            $out[] = [
                'projet_id' => isset($p['projet_id']) && (int) $p['projet_id'] > 0 ? (int) $p['projet_id'] : null,
                'categorie' => (string) ($p['categorie'] ?? ''),
                'sous_categorie' => (string) ($p['sous_categorie'] ?? ''),
                'montant' => $montant,
            ];
        }

        return $out;
    }
}
