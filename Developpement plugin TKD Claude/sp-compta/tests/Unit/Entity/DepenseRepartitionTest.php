<?php

declare(strict_types=1);

namespace SpCompta\Tests\Unit\Entity;

use SpCompta\Accounting\ProjetBilan;
use SpCompta\Admin\DepenseScreen;
use SpCompta\Entity\Depense;
use SpCompta\Entity\Projet;
use SpCompta\Repository\DepenseRepository;
use WP_UnitTestCase;

/**
 * Répartition d'une dépense entre plusieurs projets (17/12/2026).
 * Scénarios BDD documentés dans src/Entity/Depense.md.
 */
final class DepenseRepartitionTest extends WP_UnitTestCase
{
    /** Ticket Carrefour de 140 € : 100 € Noël (7), 30 € Gala (8), le reste sans projet. */
    private function ticket(): Depense
    {
        return new Depense(5, 1, '2026-12-05', 140.0, null, '60', 'Carrefour', 'CB', '', 'marchandises', null, [
            ['projet_id' => 7, 'categorie' => '', 'sous_categorie' => '', 'montant' => 100.0],
            ['projet_id' => 8, 'categorie' => '60', 'sous_categorie' => 'fournitures_consommables', 'montant' => 30.0],
        ]);
    }

    /** @test */
    public function a_split_expense_becomes_its_parts_plus_the_rest(): void
    {
        // Given the 140 € ticket split 100 / 30
        // When it is split
        $parts = Depense::eclater([$this->ticket()]);

        // Then there are three lines whose sum is still 140 €
        $this->assertCount(3, $parts);
        $this->assertSame([7, 8, null], array_map(static fn (Depense $d): ?int => $d->projetId(), $parts));
        $this->assertSame([100.0, 30.0, 10.0], array_map(static fn (Depense $d): float => $d->montant(), $parts));
        $this->assertTrue($parts[2]->estUnePart());
        $this->assertSame(140.0, $parts[2]->montantTotal());
    }

    /** @test */
    public function a_part_without_category_takes_the_expense_category(): void
    {
        // Given the ticket (part 1 has no category of its own)
        $parts = Depense::eclater([$this->ticket()]);

        // Then part 1 and the rest use the expense category, part 2 keeps its own
        $this->assertSame('marchandises', $parts[0]->sousCategorie());
        $this->assertSame('fournitures_consommables', $parts[1]->sousCategorie());
        $this->assertSame('marchandises', $parts[2]->sousCategorie());
    }

    /** @test */
    public function an_expense_without_parts_is_unchanged(): void
    {
        // Given an ordinary expense
        $d = new Depense(6, 1, '2026-12-05', 50.0, null, '60', null, '', '', 'fournitures_consommables', 7);

        // When the list is split
        $parts = Depense::eclater([$d]);

        // Then it is returned as is
        $this->assertSame([$d], $parts);
        $this->assertFalse($d->estRepartie());
    }

    /** @test */
    public function each_project_bilan_counts_only_its_part(): void
    {
        // Given the split ticket
        $lignes = Depense::eclater([$this->ticket()]);

        // When the bilans are computed
        $noel = ProjetBilan::pour(new Projet(7, 1, 'Noël'), $lignes, []);
        $gala = ProjetBilan::pour(new Projet(8, 1, 'Gala'), $lignes, []);
        $repartition = ProjetBilan::repartition($lignes, []);

        // Then Noël 100 €, Gala 30 €, fonctionnement courant 10 €
        $this->assertSame(100.0, $noel['depenses']);
        $this->assertSame(30.0, $gala['depenses']);
        $this->assertSame(-10.0, $repartition['fonctionnement_net']);
        $this->assertSame(-130.0, $repartition['projets_net']);
    }

    /** @test */
    public function parts_are_read_from_the_form(): void
    {
        // Given the form lines (French amounts, an empty line)
        $brutes = [
            ['projet_id' => '7', 'montant' => '100', 'sous_categorie' => ''],
            ['projet_id' => '8', 'montant' => '30,00', 'sous_categorie' => 'fournitures_consommables'],
            ['projet_id' => '', 'montant' => '', 'sous_categorie' => ''],
        ];

        // When they are read for a 140 € expense
        $parts = DepenseScreen::lireParts($brutes, 140.0, [7, 8]);

        // Then two parts are kept
        $this->assertCount(2, $parts);
        $this->assertSame(30.0, $parts[1]['montant']);
        $this->assertSame('fournitures_consommables', $parts[1]['sous_categorie']);
    }

    /** @test */
    public function parts_cannot_exceed_the_expense(): void
    {
        // Given parts totalling 150 € for a 140 € expense
        $this->expectException(\InvalidArgumentException::class);

        // When they are read, Then it is refused
        DepenseScreen::lireParts([['projet_id' => '7', 'montant' => '100'], ['projet_id' => '8', 'montant' => '50']], 140.0, [7, 8]);
    }

    /** @test */
    public function a_part_cannot_target_a_project_of_another_season(): void
    {
        // Given a part on project 99, not in the season
        $this->expectException(\InvalidArgumentException::class);

        // When it is read, Then it is refused
        DepenseScreen::lireParts([['projet_id' => '99', 'montant' => '10']], 140.0, [7, 8]);
    }

    /** @test */
    public function parts_are_stored_as_json_with_the_project_first(): void
    {
        // Given the ticket parts
        $json = (string) DepenseRepository::partsEnJson($this->ticket()->parts());

        // Then the project key comes first (searched as "projet_id":N,) and it reads back the same
        $this->assertStringContainsString('{"projet_id":7,', $json);
        $this->assertSame($this->ticket()->parts(), (new Depense(5, 1, '2026-12-05', 140.0, null, '', null, '', '', '', null, DepenseRepository::partsDeJson($json)))->parts());
        $this->assertNull(DepenseRepository::partsEnJson([]));
    }
}
