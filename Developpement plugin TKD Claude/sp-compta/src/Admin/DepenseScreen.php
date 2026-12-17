<?php

declare(strict_types=1);

namespace SpCompta\Admin;

use SpCompta\Accounting\Categories;
use SpCompta\Accounting\ProjetBilan;
use SpCompta\Capabilities;
use SpCompta\Entity\Depense;
use SpCompta\Media\AttachmentLink;
use SpCompta\Media\AttachmentUploader;
use SpCompta\Repository\DepenseRepository;
use SpCompta\Repository\ExerciceRepository;
use SpCompta\Repository\FournisseurRepository;
use SpCompta\Repository\ProjetRepository;

final class DepenseScreen implements AdminScreen
{
    private const SLUG = 'sp-compta-depenses';
    private const ACTION_SAVE = 'sp_compta_save_depense';
    private const ACTION_DELETE = 'sp_compta_delete_depense';
    private const NONCE = 'sp_compta_depense_nonce';
    private const MODES_PAIEMENT = ['CB', 'cheque', 'especes', 'virement', 'prelevement'];

    public function __construct(
        private DepenseRepository $repository,
        private ExerciceRepository $exerciceRepository,
        private FournisseurRepository $fournisseurRepository,
        private AttachmentUploader $attachmentUploader,
        private ?ProjetRepository $projetRepository = null
    ) {
    }

    public function projetRepository(): ?ProjetRepository
    {
        return $this->projetRepository;
    }

    public function registerHooks(): void
    {
        add_action('admin_post_' . self::ACTION_SAVE, [$this, 'handleSave']);
        add_action('admin_post_' . self::ACTION_DELETE, [$this, 'handleDelete']);
    }

    /**
     * @return list<string>
     */
    public static function modesPaiement(): array
    {
        return self::MODES_PAIEMENT;
    }

    public function slug(): string
    {
        return self::SLUG;
    }

    public function title(): string
    {
        return 'Depenses';
    }

    public function menuLabel(): string
    {
        return 'Depenses';
    }

    public function render(): void
    {
        if (!current_user_can(Capabilities::MANAGE_COMPTA)) {
            wp_die(esc_html__('Acces non autorise.', 'sp-compta'));
        }

        echo '<div class="wrap"><h1>Depenses</h1>';

        $exerciceActif = $this->exerciceRepository->active();

        if ($exerciceActif === null) {
            echo '<p>Aucun exercice actif. Creez et activez un exercice dans la page Parametres avant de saisir des depenses.</p></div>';

            return;
        }

        if (isset($_GET['sp_compta_erreur'])) {
            echo '<div class="notice notice-error"><p>' . esc_html(sanitize_text_field(wp_unslash($_GET['sp_compta_erreur']))) . '</p></div>';
        }

        $editing = isset($_GET['edit']) ? $this->repository->find((int) $_GET['edit']) : null;
        $searchTerm = isset($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : '';

        $this->renderForm($editing, (int) $exerciceActif->id());
        $this->renderSearchBox($searchTerm);
        $this->renderList((int) $exerciceActif->id(), $searchTerm);
        echo '</div>';
    }

    private function renderSearchBox(string $term): void
    {
        echo '<form method="get" style="margin:1em 0;">';
        echo '<input type="hidden" name="page" value="' . esc_attr(self::SLUG) . '">';
        echo '<input type="search" name="s" value="' . esc_attr($term) . '" placeholder="Rechercher une depense...">';
        echo ' <button type="submit" class="button">Rechercher</button>';
        if ($term !== '') {
            echo ' <a class="button" href="' . esc_url(admin_url('admin.php?page=' . self::SLUG)) . '">Reinitialiser</a>';
        }
        echo '</form>';
    }

    private function renderForm(?Depense $depense, int $defaultExerciceId): void
    {
        $id = $depense !== null ? (string) $depense->id() : '';
        $exerciceId = $depense !== null ? $depense->exerciceId() : $defaultExerciceId;
        $date = $depense !== null ? $depense->date() : gmdate('Y-m-d');
        $montant = $depense !== null ? (string) $depense->montant() : '';
        $fournisseurId = $depense !== null ? $depense->fournisseurId() : null;
        $sousCategorie = $depense !== null ? $depense->sousCategorie() : '';
        $detail = $depense !== null ? (string) $depense->detail() : '';
        $modePaiement = $depense !== null ? $depense->modePaiement() : '';
        $justificatif = $depense !== null ? $depense->justificatif() : '';
        $projetId = $depense !== null ? $depense->projetId() : null;

        echo '<h2>' . ($depense !== null ? 'Modifier' : 'Ajouter') . ' une depense</h2>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" enctype="multipart/form-data">';
        wp_nonce_field(self::NONCE);
        echo '<input type="hidden" name="action" value="' . esc_attr(self::ACTION_SAVE) . '">';
        echo '<input type="hidden" name="id" value="' . esc_attr($id) . '">';
        echo '<input type="hidden" name="exercice_id" value="' . esc_attr((string) $exerciceId) . '">';
        echo '<table class="form-table"><tbody>';
        echo '<tr><th><label for="sp-compta-date">Date</label></th>';
        echo '<td><input type="date" id="sp-compta-date" name="date" value="' . esc_attr($date) . '" required></td></tr>';
        echo '<tr><th><label for="sp-compta-montant">Montant</label></th>';
        echo '<td><input type="number" step="0.01" id="sp-compta-montant" name="montant" value="' . esc_attr($montant) . '" required></td></tr>';
        echo '<tr><th><label for="sp-compta-fournisseur">Fournisseur</label></th><td><select id="sp-compta-fournisseur" name="fournisseur_id">';
        echo '<option value="">-- Aucun --</option>';
        foreach ($this->fournisseurRepository->all() as $fournisseur) {
            $selected = $fournisseurId === $fournisseur->id() ? ' selected' : '';
            echo '<option value="' . esc_attr((string) $fournisseur->id()) . '"' . $selected . '>' . esc_html($fournisseur->nom()) . '</option>';
        }
        echo '</select></td></tr>';
        $selectProjet = ProjetChamp::select(
            ProjetChamp::options($this->projetRepository, $exerciceId, $projetId),
            $projetId,
            'sp-compta-projet'
        );
        if ($selectProjet !== '') {
            echo '<tr><th><label for="sp-compta-projet">Projet (facultatif)</label></th><td>' . $selectProjet
                . '<p class="description">Pour isoler le coût d\'un projet de la saison (fête de Noël, matériel…) — voir l\'onglet Projets.</p></td></tr>';
            $projetsParts = ProjetChamp::options($this->projetRepository, $exerciceId, null);
            // Une part peut viser un projet clôturé depuis : il reste proposé pour ne pas la perdre.
            foreach ($depense !== null ? $depense->parts() : [] as $p) {
                if ($p['projet_id'] !== null && !in_array($p['projet_id'], array_map(static fn ($x): int => (int) $x->id(), $projetsParts), true)) {
                    $clos = $this->projetRepository !== null ? $this->projetRepository->find($p['projet_id']) : null;
                    if ($clos !== null) {
                        $projetsParts[] = $clos;
                    }
                }
            }
            $this->renderRepartition($depense, $projetsParts);
        }
        echo '<tr><th><label for="sp-compta-sous-categorie">Categorie</label></th><td><select id="sp-compta-sous-categorie" name="sous_categorie">';
        echo '<option value="">--</option>';
        foreach (Categories::DEPENSE as $code => $definition) {
            echo '<optgroup label="' . esc_attr(Categories::libelleCategorie(Categories::DEPENSE, $code)) . '">';
            foreach ($definition['sous_categories'] as $key => $label) {
                $selected = $key === $sousCategorie ? ' selected' : '';
                echo '<option value="' . esc_attr($key) . '"' . $selected . '>' . esc_html($label) . '</option>';
            }
            echo '</optgroup>';
        }
        echo '</select></td></tr>';
        echo '<tr><th><label for="sp-compta-detail">Detail</label></th>';
        echo '<td><textarea id="sp-compta-detail" name="detail" class="large-text" rows="2">' . esc_textarea($detail) . '</textarea></td></tr>';
        echo '<tr><th><label for="sp-compta-mode">Mode de paiement</label></th><td><select id="sp-compta-mode" name="mode_paiement">';
        echo '<option value="">--</option>';
        foreach (self::MODES_PAIEMENT as $mode) {
            $selected = $mode === $modePaiement ? ' selected' : '';
            echo '<option value="' . esc_attr($mode) . '"' . $selected . '>' . esc_html($mode) . '</option>';
        }
        echo '</select></td></tr>';
        echo '<tr><th><label for="sp-compta-justificatif">Justificatif</label></th>';
        echo '<td><input type="file" id="sp-compta-justificatif" name="justificatif">';
        $justificatifLink = AttachmentLink::render($justificatif);
        if ($justificatifLink !== '') {
            echo '<p class="description">Fichier actuel : ' . $justificatifLink . '</p>';
        }
        echo '</td></tr>';
        echo '</tbody></table>';
        submit_button($depense !== null ? 'Mettre a jour' : 'Ajouter');
        echo '</form>';
    }

    /**
     * Répartition d'une dépense entre plusieurs projets (17/12/2026) : des parts
     * (projet, montant, catégorie facultative) ; le reste du montant reste en
     * fonctionnement courant. Voir Entity/Depense.md.
     *
     * @param \SpCompta\Entity\Projet[] $projets
     */
    private function renderRepartition(?Depense $depense, array $projets): void
    {
        $parts = $depense !== null ? $depense->parts() : [];
        $optionsProjet = static function (?int $choisi) use ($projets): string {
            $html = '<option value="">— Sans projet (fonctionnement courant) —</option>';
            foreach ($projets as $p) {
                $html .= '<option value="' . esc_attr((string) $p->id()) . '"' . ($p->id() === $choisi ? ' selected' : '') . '>' . esc_html($p->nom()) . '</option>';
            }

            return $html;
        };
        $optionsCategorie = static function (string $choisie): string {
            $html = '<option value="">— Même catégorie que la dépense —</option>';
            foreach (Categories::DEPENSE as $code => $definition) {
                $html .= '<optgroup label="' . esc_attr(Categories::libelleCategorie(Categories::DEPENSE, $code)) . '">';
                foreach ($definition['sous_categories'] as $key => $label) {
                    $html .= '<option value="' . esc_attr((string) $key) . '"' . ((string) $key === $choisie ? ' selected' : '') . '>' . esc_html($label) . '</option>';
                }
                $html .= '</optgroup>';
            }

            return $html;
        };
        $ligne = static function (int $i, ?int $projet, string $montant, string $sous) use ($optionsProjet, $optionsCategorie): string {
            return '<tr class="sp-part"><td><select name="parts[' . $i . '][projet_id]">' . $optionsProjet($projet) . '</select></td>'
                . '<td><input type="text" inputmode="decimal" class="small-text sp-part-montant" name="parts[' . $i . '][montant]" value="' . esc_attr($montant) . '" placeholder="0,00"> €</td>'
                . '<td><select name="parts[' . $i . '][sous_categorie]">' . $optionsCategorie($sous) . '</select></td>'
                . '<td><button type="button" class="button-link sp-part-retirer" aria-label="Retirer cette part">✕</button></td></tr>';
        };

        echo '<tr><th>Répartition</th><td>';
        echo '<input type="hidden" name="repartition_envoyee" value="1">';
        echo '<label><input type="checkbox" id="sp-compta-repartir" name="repartir" value="1"' . ($parts !== [] ? ' checked' : '') . '> '
            . 'Répartir ce montant entre plusieurs projets (ex. un ticket de courses pour deux fêtes)</label>';
        echo '<div id="sp-compta-parts"' . ($parts === [] ? ' hidden' : '') . ' style="margin-top:8px">';
        echo '<table class="widefat" style="max-width:760px"><thead><tr><th>Projet</th><th>Montant</th><th>Catégorie</th><th></th></tr></thead><tbody id="sp-compta-parts-corps">';
        $i = 0;
        foreach ($parts as $p) {
            echo $ligne($i++, $p['projet_id'], number_format((float) $p['montant'], 2, ',', ''), (string) $p['sous_categorie']);
        }
        if ($parts === []) {
            echo $ligne($i++, null, '', '');
            echo $ligne($i++, null, '', '');
        }
        echo '</tbody></table>';
        echo '<template id="sp-compta-part-modele">' . $ligne(999, null, '', '') . '</template>';
        echo '<p><button type="button" class="button" id="sp-compta-part-ajouter">+ Ajouter une part</button> '
            . '<span id="sp-compta-reste" style="margin-left:12px"></span></p>';
        echo '<p class="description">Le reste du montant (non attribué) reste en fonctionnement courant, dans la catégorie de la dépense.</p>';
        echo '</div>';
        ?>
<script>
(function () {
    var c = document.getElementById('sp-compta-repartir'), bloc = document.getElementById('sp-compta-parts'),
        corps = document.getElementById('sp-compta-parts-corps'), modele = document.getElementById('sp-compta-part-modele'),
        total = document.getElementById('sp-compta-montant'), reste = document.getElementById('sp-compta-reste'),
        projet = document.getElementById('sp-compta-projet'), form = c && c.form, n = 1000;
    if (!c) { return; }
    function lire(v) { v = String(v || '').replace(/\s|€/g, '').replace(',', '.'); var x = parseFloat(v); return isFinite(x) && x > 0 ? x : 0; }
    function eur(x) { return x.toFixed(2).replace('.', ',') + ' €'; }
    function maj() {
        if (projet) { projet.disabled = c.checked; }
        bloc.hidden = !c.checked;
        var s = 0; corps.querySelectorAll('.sp-part-montant').forEach(function (i) { s += lire(i.value); });
        var r = Math.round((lire(total.value) - s) * 100) / 100;
        reste.innerHTML = r < 0 ? '<strong style="color:#b32d2e">Les parts dépassent le montant de ' + eur(-r) + '</strong>'
            : 'Reste en fonctionnement courant : <strong>' + eur(r) + '</strong>';
        return r;
    }
    c.addEventListener('change', maj);
    total.addEventListener('input', maj);
    corps.addEventListener('input', maj);
    corps.addEventListener('click', function (e) {
        if (e.target.classList.contains('sp-part-retirer')) { e.target.closest('tr').remove(); maj(); }
    });
    document.getElementById('sp-compta-part-ajouter').addEventListener('click', function () {
        corps.insertAdjacentHTML('beforeend', modele.innerHTML.replace(/parts\[999\]/g, 'parts[' + (n++) + ']'));
    });
    form.addEventListener('submit', function (e) {
        if (c.checked && maj() < 0) { e.preventDefault(); alert('Les parts dépassent le montant de la dépense.'); }
    });
    maj();
})();
</script>
        <?php
        echo '</td></tr>';
    }

    private function renderList(int $exerciceId, string $searchTerm): void
    {
        echo '<h2>Depenses de l\'exercice en cours</h2>';
        echo '<table class="widefat striped"><thead><tr>';
        echo '<th>Date</th><th>Montant</th><th>Fournisseur</th><th>Categorie</th><th>Projet</th><th>Mode</th><th>Justificatif</th><th></th>';
        echo '</tr></thead><tbody>';

        $fournisseurNoms = [];
        foreach ($this->fournisseurRepository->all() as $fournisseur) {
            $fournisseurNoms[$fournisseur->id()] = $fournisseur->nom();
        }
        $projetNoms = ProjetChamp::noms($this->projetRepository, $exerciceId);

        foreach ($this->repository->forExercice($exerciceId) as $depense) {
            $fournisseurNom = $depense->fournisseurId() !== null
                ? ($fournisseurNoms[$depense->fournisseurId()] ?? '')
                : '';
            $categorieLabel = $depense->categorie() !== ''
                ? Categories::libelleCategorie(Categories::DEPENSE, $depense->categorie())
                    . ' · ' . Categories::libelleSousCategorie(Categories::DEPENSE, $depense->categorie(), $depense->sousCategorie())
                : '';
            $projetNom = $depense->projetId() !== null ? ($projetNoms[$depense->projetId()] ?? '') : '';
            if ($depense->estRepartie()) {
                $morceaux = [];
                foreach ($depense->parts() as $p) {
                    $morceaux[] = ($p['projet_id'] !== null ? ($projetNoms[$p['projet_id']] ?? 'Projet supprimé') : 'Sans projet')
                        . ' ' . number_format((float) $p['montant'], 2, ',', ' ') . ' €';
                }
                if ($depense->reste() > 0) {
                    $morceaux[] = 'reste ' . number_format($depense->reste(), 2, ',', ' ') . ' €';
                }
                $projetNom = 'Répartie : ' . implode(', ', $morceaux);
            }

            if (!Search::matches($searchTerm, [
                $depense->date(),
                $depense->montant(),
                $fournisseurNom,
                $categorieLabel,
                $depense->detail(),
                $projetNom,
            ])) {
                continue;
            }

            $editUrl = add_query_arg(['page' => self::SLUG, 'edit' => $depense->id()], admin_url('admin.php'));
            $deleteUrl = wp_nonce_url(
                add_query_arg(
                    ['action' => self::ACTION_DELETE, 'id' => $depense->id()],
                    admin_url('admin-post.php')
                ),
                self::NONCE
            );

            echo '<tr>';
            echo '<td>' . esc_html($depense->date()) . '</td>';
            echo '<td>' . esc_html(number_format($depense->montant(), 2)) . '</td>';
            echo '<td>' . esc_html($fournisseurNom) . '</td>';
            echo '<td>' . esc_html($categorieLabel) . '</td>';
            echo '<td>' . esc_html($projetNom) . '</td>';
            echo '<td>' . esc_html($depense->modePaiement()) . '</td>';
            echo '<td>' . AttachmentLink::render($depense->justificatif()) . '</td>';
            echo '<td><a href="' . esc_url($editUrl) . '">Modifier</a> | ';
            echo '<a href="' . esc_url($deleteUrl) . '" onclick="return confirm(\'Supprimer cette depense ?\');">Supprimer</a></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }

    public function handleSave(): void
    {
        check_admin_referer(self::NONCE);

        if (!current_user_can(Capabilities::MANAGE_COMPTA)) {
            wp_die(esc_html__('Acces non autorise.', 'sp-compta'));
        }

        try {
            $this->saveFromRequest($_POST, $_FILES);
        } catch (\InvalidArgumentException $e) {
            $retour = ['page' => self::SLUG, 'sp_compta_erreur' => rawurlencode($e->getMessage())];
            if (!empty($_POST['id'])) {
                $retour['edit'] = (int) $_POST['id'];
            }
            wp_safe_redirect(add_query_arg($retour, admin_url('admin.php')));
            exit;
        }

        wp_safe_redirect(add_query_arg(['page' => self::SLUG, 'saved' => 1], admin_url('admin.php')));
        exit;
    }

    public function handleDelete(): void
    {
        check_admin_referer(self::NONCE);

        if (!current_user_can(Capabilities::MANAGE_COMPTA)) {
            wp_die(esc_html__('Acces non autorise.', 'sp-compta'));
        }

        $this->deleteFromRequest($_GET);

        wp_safe_redirect(add_query_arg(['page' => self::SLUG, 'deleted' => 1], admin_url('admin.php')));
        exit;
    }

    /**
     * @param array<string, mixed> $request
     * @param array<string, mixed> $files
     */
    public function saveFromRequest(array $request, array $files = []): Depense
    {
        $id = isset($request['id']) && $request['id'] !== '' ? (int) $request['id'] : null;
        $fournisseurId = isset($request['fournisseur_id']) && $request['fournisseur_id'] !== ''
            ? (int) $request['fournisseur_id']
            : null;
        $modePaiement = in_array($request['mode_paiement'] ?? '', self::MODES_PAIEMENT, true)
            ? $request['mode_paiement']
            : '';
        $sousCategorieKey = sanitize_text_field(wp_unslash($request['sous_categorie'] ?? ''));
        $categorieCode = Categories::categorieDeSousCategorie(Categories::DEPENSE, $sousCategorieKey);
        $sousCategorie = $categorieCode !== null ? $sousCategorieKey : '';
        $categorie = $categorieCode ?? '';

        $existingJustificatif = '';
        $existingProjetId = null;
        $existingParts = [];
        if ($id !== null) {
            $existing = $this->repository->find($id);
            if ($existing !== null) {
                $existingJustificatif = $existing->justificatif();
                $existingProjetId = $existing->projetId();
                $existingParts = $existing->parts();
            }
        }
        $exerciceId = (int) ($request['exercice_id'] ?? 0);
        $montant = isset($request['montant']) ? (float) $request['montant'] : 0.0;
        $projetId = ProjetChamp::resoudre($this->projetRepository, $request, $exerciceId, $existingProjetId);

        // Répartition : envoyée par le formulaire (case cochée ou non), sinon on garde l'existante.
        if (!empty($request['repartition_envoyee'])) {
            $parts = !empty($request['repartir'])
                ? self::lireParts((array) ($request['parts'] ?? []), $montant, $this->idsProjetsDeSaison($exerciceId))
                : [];
        } else {
            $parts = $existingParts;
            if ($parts !== [] && array_sum(array_column($parts, 'montant')) > $montant + 0.005) {
                throw new \InvalidArgumentException('Le montant est plus petit que les parts de la répartition : modifiez la répartition.');
            }
        }
        // Une seule part qui prend tout le montant, sans catégorie propre = un simple projet.
        if (count($parts) === 1 && abs($parts[0]['montant'] - $montant) < 0.005 && $parts[0]['sous_categorie'] === '') {
            $projetId = $parts[0]['projet_id'];
            $parts = [];
        }

        $justificatif = $this->attachmentUploader->handle($files, 'justificatif', $existingJustificatif);

        $depense = new Depense(
            $id,
            $exerciceId,
            sanitize_text_field(wp_unslash($request['date'] ?? '')),
            $montant,
            $fournisseurId,
            $categorie,
            sanitize_textarea_field(wp_unslash($request['detail'] ?? '')),
            $modePaiement,
            $justificatif,
            $sousCategorie,
            $parts !== [] ? null : $projetId,
            $parts
        );

        return $this->repository->save($depense);
    }

    /**
     * Lit les parts envoyées (parts[i][projet_id|montant|sous_categorie]).
     * Règles : montant > 0 (lignes vides ignorées), projet de la saison ou sans
     * projet, catégorie du référentiel ou vide (= celle de la dépense), somme des
     * parts ≤ montant de la dépense. Lève InvalidArgumentException sinon.
     *
     * @param array<int|string, mixed> $brutes
     * @param int[] $projetsValides
     * @return array<int, array{projet_id: ?int, categorie: string, sous_categorie: string, montant: float}>
     */
    public static function lireParts(array $brutes, float $montant, array $projetsValides): array
    {
        $parts = [];
        foreach ($brutes as $b) {
            if (!is_array($b)) {
                continue;
            }
            $m = ProjetBilan::montantSaisi($b['montant'] ?? '');
            if ($m <= 0.0) {
                continue;
            }
            $projet = (int) ($b['projet_id'] ?? 0);
            if ($projet > 0 && !in_array($projet, $projetsValides, true)) {
                throw new \InvalidArgumentException('Une part vise un projet qui n\'est pas de cette saison.');
            }
            $sous = sanitize_text_field(wp_unslash((string) ($b['sous_categorie'] ?? '')));
            $code = $sous !== '' ? Categories::categorieDeSousCategorie(Categories::DEPENSE, $sous) : null;
            $parts[] = [
                'projet_id' => $projet > 0 ? $projet : null,
                'categorie' => $code !== null ? (string) $code : '',
                'sous_categorie' => $code !== null ? $sous : '',
                'montant' => round($m, 2),
            ];
        }
        if (array_sum(array_column($parts, 'montant')) > $montant + 0.005) {
            throw new \InvalidArgumentException('Les parts dépassent le montant de la dépense.');
        }

        return $parts;
    }

    /** @return int[] */
    private function idsProjetsDeSaison(int $exerciceId): array
    {
        if ($this->projetRepository === null) {
            return [];
        }

        return array_map(static fn ($p): int => (int) $p->id(), $this->projetRepository->forExercice($exerciceId));
    }

    /**
     * @param array<string, mixed> $request
     */
    public function deleteFromRequest(array $request): bool
    {
        $id = isset($request['id']) ? (int) $request['id'] : 0;

        if ($id <= 0) {
            return false;
        }

        return $this->repository->delete($id);
    }
}
