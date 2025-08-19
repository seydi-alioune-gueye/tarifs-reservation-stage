<?php
// Sécurité : Empêche l'accès direct au fichier en vérifiant que WordPress est chargé.
// ABSPATH est défini uniquement lorsque WordPress est exécuté.
if (!defined('ABSPATH')) {
    exit;
}

// Ajoute une action lors de l'initialisation de l'admin WordPress
add_action('admin_init', function() {
    /**
     * Enregistre l'option "afficher_tarif_stage"
     * - Groupe d'options : reservation_settings_group
     * - Nom de l'option : afficher_tarif_stage
     * - Valeur par défaut : 1 (affiché)
     */
    register_setting(
        'reservation_settings_group', // Groupe d'options
        'afficher_tarif_stage',       // Nom de l'option en BDD
        ['default' => 1]              // Valeur par défaut
    );

    /**
     * Ajoute un champ de réglage dans l'admin
     * - ID du champ : afficher_tarif_stage
     * - Label : "Afficher tarif stage"
     * - Callback : fonction anonyme qui affiche le HTML du champ
     * - Page cible : reservation_settings
     * - Section : main_section
     */
    add_settings_field(
        'afficher_tarif_stage', // ID du champ
        'Afficher tarif stage', // Label affiché à gauche
        function() {
            // Récupère la valeur de l'option (1 ou 0)
            $value = get_option('afficher_tarif_stage', 1);

            // Affiche une case à cocher, cochée si la valeur est 1
            echo '<input type="checkbox" name="afficher_tarif_stage" value="1" ' 
                . checked(1, $value, false) . '>';
        },
        'reservation_settings', // Page où afficher le champ (doit exister)
        'main_section'          // Section où afficher le champ (doit exister)
    );
});


// Ajoute un élément de menu dans l'administration WordPress.
add_action('admin_menu', 'trs_tarifs_menu');

/**
 * Crée un menu personnalisé dans le back-office de WordPress.
 * Nom : "Tarifs Reservation Stage"
 * Accessible uniquement aux utilisateurs ayant la capacité 'manage_options' (administrateurs).
 */
function trs_tarifs_menu() {
    add_menu_page(
        'Gestion des Tarifs',            // Titre de la page (balise <title>).
        'Tarifs Reservation Stage',      // Libellé du menu dans la barre latérale.
        'manage_options',                 // Capacité requise pour voir ce menu.
        'tarifs_reservation_stage',       // Slug unique de la page.
        'trs_afficher_page_tarifs',       // Fonction callback qui affiche la page.
        'dashicons-admin-generic',        // Icône Dashicon associée au menu.
        7                                 // Position du menu (juste après les pages).
    );
}

/**
 * Affiche la page d'administration de gestion des tarifs.
 * Contient :
 * - Formulaire d'ajout/modification
 * - Tableau listant les tarifs
 * - Gestion des actions (ajouter, modifier, supprimer, rechercher)
 */
function trs_afficher_page_tarifs() {
    global $wpdb; // Objet global pour interagir avec la base de données WordPress.

    // Nom complet de la table (avec préfixe) contenant les tarifs.
    $table = $wpdb->prefix . 'tarifs';

    // Liste des classes proposées.
    $classes = ["CM1", "CM2", "6ème", "5ème", "4ème", "3ème", "Seconde", "Première", "Terminale"];

    // Liste des stages proposés.
    $stages = [
        "Stage d’été et de Pré-Rentrée",
        "Stage de Toussaint",
        "Stage de Noël",
        "Stage de Pâques au printemps",
        "Stage d’hiver en février",
        "Stage de préparation Brevet Français",
        "Stage de préparation BAC Français",
        "Stage Parcoursup"
    ];

    // Variables pour afficher un message de retour utilisateur (succès ou erreur).
    $message = '';
    $message_type = 'updated'; // 'updated' pour succès, 'error' pour erreur.

    // Traitement des actions envoyées via formulaire POST.
    if (isset($_POST['action'])) {
        // Sécurisation et typage des données reçues.
        $classe_post = sanitize_text_field($_POST['classe'] ?? '');
        $stage_post = sanitize_text_field($_POST['stage'] ?? '');
        $prix_post = floatval($_POST['prix'] ?? 0);
        $id_post = intval($_POST['id'] ?? 0);

        // --- Action : Ajouter un tarif ---
        if ($_POST['action'] == 'ajouter') {
            // Vérifie si un tarif identique existe déjà.
            $exists = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE classe = %s AND stage = %s",
                $classe_post, $stage_post
            ));
            if ($exists > 0) {
                // Tarif déjà existant → Erreur.
                $message = "Ce tarif pour la combinaison Classe='$classe_post' et Stage='$stage_post' existe déjà.";
                $message_type = 'error';
            } else {
                // Insère un nouveau tarif.
                $wpdb->insert($table, [
                    'classe' => $classe_post,
                    'stage' => $stage_post,
                    'prix' => $prix_post,
                ]);
                $message = 'Tarif ajouté avec succès.';
                $_POST = []; // Réinitialise le formulaire.
            }
        }
        // --- Action : Modifier un tarif ---
        elseif ($_POST['action'] == 'modifier' && $id_post > 0) {
            // Vérifie que le tarif modifié ne crée pas de doublon avec un autre.
            $exists = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE classe = %s AND stage = %s AND id != %d",
                $classe_post, $stage_post, $id_post
            ));
            if ($exists > 0) {
                $message = "Ce tarif pour la combinaison Classe='$classe_post' et Stage='$stage_post' existe déjà.";
                $message_type = 'error';
            } else {
                // Met à jour l'entrée existante.
                $wpdb->update($table, [
                    'classe' => $classe_post,
                    'stage' => $stage_post,
                    'prix' => $prix_post,
                ], ['id' => $id_post]);
                $message = 'Tarif modifié avec succès.';
                $_POST = [];
                $_GET['edit'] = null; // Quitte le mode édition.
            }
        }
        // --- Action : Supprimer un tarif ---
        elseif ($_POST['action'] == 'supprimer' && $id_post > 0) {
            $wpdb->delete($table, ['id' => $id_post]);
            $message = 'Tarif supprimé.';
        }
    }

    // Récupère le terme de recherche éventuel.
    $search = isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '';

    // Récupère les infos d'un tarif en mode "édition".
    $edit_tarif = null;
    if (isset($_GET['edit']) && intval($_GET['edit']) > 0) {
        $edit_tarif = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE id = %d", intval($_GET['edit'])
        ));
    }

    // Si une recherche est effectuée → filtre les résultats.
    if ($search) {
        $like = '%' . $wpdb->esc_like($search) . '%';
        $tarifs = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE classe LIKE %s OR stage LIKE %s ORDER BY classe, stage",
            $like, $like
        ));
    } else {
        // Sinon, récupère tous les tarifs triés par classe et stage.
        $tarifs = $wpdb->get_results("SELECT * FROM $table ORDER BY classe, stage");
    }
    ?>

    <!-- Interface d'administration -->
    <div class="wrap">
        <h1>Gestion des Tarifs</h1>

        <!-- Message de confirmation ou d'erreur -->
        <?php if ($message): ?>
            <div class="<?php echo $message_type === 'error' ? 'error' : 'updated'; ?> notice is-dismissible">
                <p><?php echo esc_html($message); ?></p>
            </div>
        <?php endif; ?>

        <!-- Formulaire de recherche -->
        <form method="get" action="">
            <input type="hidden" name="page" value="tarifs_reservation_stage" />
            <input type="search" name="search" value="<?php echo esc_attr($search); ?>" placeholder="Rechercher classe ou stage..." class="regular-text" />
            <input type="submit" class="button" value="Rechercher" />
            <?php if ($search): ?>
                <!-- Bouton pour réinitialiser la recherche -->
                <a href="<?php echo admin_url('admin.php?page=tarifs_reservation_stage'); ?>" class="button">Réinitialiser</a>
            <?php endif; ?>
        </form>

        <!-- Formulaire d'ajout ou modification de tarif -->
        <h2><?php echo $edit_tarif ? 'Modifier un tarif' : 'Ajouter un tarif'; ?></h2>
        <form method="post" action="">
            <input type="hidden" name="action" value="<?php echo $edit_tarif ? 'modifier' : 'ajouter'; ?>">
            <?php if ($edit_tarif): ?>
                <input type="hidden" name="id" value="<?php echo esc_attr($edit_tarif->id); ?>">
            <?php endif; ?>

            <table class="form-table">
                <tr>
                    <th><label for="classe">Classe</label></th>
                    <td>
                        <select name="classe" id="classe" required>
                            <option value="">-- Sélectionnez une classe --</option>
                            <?php foreach ($classes as $classe): ?>
                                <option value="<?php echo esc_attr($classe); ?>" <?php selected($edit_tarif->classe ?? '', $classe); ?>>
                                    <?php echo esc_html($classe); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="stage">Stage</label></th>
                    <td>
                        <select name="stage" id="stage" required>
                            <option value="">-- Sélectionnez un stage --</option>
                            <?php foreach ($stages as $stage): ?>
                                <option value="<?php echo esc_attr($stage); ?>" <?php selected($edit_tarif->stage ?? '', $stage); ?>>
                                    <?php echo esc_html($stage); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label for="prix">Prix (€)</label></th>
                    <td>
                        <input type="number" step="0.01" min="0" name="prix" id="prix" required value="<?php echo esc_attr($edit_tarif->prix ?? ''); ?>" class="regular-text">
                    </td>
                </tr>
            </table>

            <p class="submit">
                <input type="submit" value="<?php echo $edit_tarif ? 'Mettre à jour' : 'Ajouter'; ?>" class="button button-primary" />
                <?php if ($edit_tarif): ?>
                    <a href="<?php echo admin_url('admin.php?page=tarifs_reservation_stage'); ?>" class="button">Annuler</a>
                <?php endif; ?>
            </p>
        </form>

        <!-- Liste des tarifs existants -->
        <h2>Liste des tarifs<?php if ($search) echo ' (filtré)'; ?></h2>
        <table class="widefat fixed" cellspacing="0">
            <thead>
                <tr>
                    <th>Classe</th>
                    <th>Stage</th>
                    <th>Prix (€)</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($tarifs): ?>
                    <?php foreach ($tarifs as $tarif): ?>
                        <tr>
                            <td><?php echo esc_html($tarif->classe); ?></td>
                            <td><?php echo esc_html($tarif->stage); ?></td>
                            <td><?php echo number_format($tarif->prix, 2, ',', ' '); ?></td>
                            <td>
                                <!-- Bouton Modifier -->
                                <a href="<?php echo admin_url('admin.php?page=tarifs_reservation_stage&edit=' . $tarif->id); ?>" class="button">Modifier</a>

                                <!-- Formulaire Supprimer -->
                                <form method="post" action="" style="display:inline;" onsubmit="return confirm('Voulez-vous vraiment supprimer ce tarif ?');">
                                    <input type="hidden" name="action" value="supprimer">
                                    <input type="hidden" name="id" value="<?php echo $tarif->id; ?>">
                                    <input type="submit" value="Supprimer" class="button button-link-delete">
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="4">Aucun tarif trouvé.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php
}
