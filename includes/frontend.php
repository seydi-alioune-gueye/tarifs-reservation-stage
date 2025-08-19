<?php
// Empêche l'accès direct au fichier pour des raisons de sécurité
if (!defined('ABSPATH')) {
    exit;
}

// Ajoute notre fonction au hook WordPress qui charge les scripts côté front-end
add_action('wp_enqueue_scripts', 'trs_enqueue_prix_script');

function trs_enqueue_prix_script() {
    /**
     * 1) Préparation du script JS
     * - On enregistre le fichier JS avec un "versionning" basé sur sa date de modification
     *   → Cela force le navigateur à recharger le fichier si on le modifie (cache-busting)
     */
    $handle = 'trs-prix-script'; // Identifiant unique du script
    $src    = TRS_PLUGIN_URL . 'assets/js/prix.js'; // URL vers le JS
    $ver    = file_exists(TRS_PLUGIN_PATH . 'assets/js/prix.js')
        ? filemtime(TRS_PLUGIN_PATH . 'assets/js/prix.js') // Timestamp dernière modif
        : '1.0'; // Valeur par défaut si fichier introuvable

    wp_register_script($handle, $src, [], $ver, true); // true = charger en footer

    /**
     * 2) Récupération des tarifs en BDD
     * - On lit la table personnalisée "tarifs"
     * - Structure finale : $tarifs['nom_classe']['nom_stage'] = prix
     */
    global $wpdb;
    $table  = $wpdb->prefix . 'tarifs'; // Préfixe wp_ adaptable selon config
    $rows   = $wpdb->get_results("SELECT classe, stage, prix FROM $table", ARRAY_A);
    $tarifs = [];

    if ($rows) {
        foreach ($rows as $r) {
            // Cast en float pour éviter problèmes de type dans JS
            $tarifs[$r['classe']][$r['stage']] = (float) $r['prix'];
        }
    }

    /**
     * 3) Lecture de l’option d’affichage depuis WordPress
     * - Cette option est définie dans l'admin : 1 = afficher, 0 = masquer
     * - Valeur par défaut = 1 (afficher)
     */
    $afficher = (int) get_option('afficher_tarif_stage', 1);

    /**
     * 4) Passage des données PHP → JavaScript
     * - wp_localize_script() crée une variable JS globale accessible dans prix.js
     * - Ici, la variable globale est "trsStageSettings"
     */
    wp_localize_script($handle, 'trsStageSettings', [
        'afficherPrix' => $afficher, // 1 ou 0
        'tarifs'       => $tarifs,   // Tableau des prix
    ]);

    /**
     * 5) Envoi du script dans la page
     * - Important : on l'enregistre d'abord (wp_register_script) puis on le charge (wp_enqueue_script)
     */
    wp_enqueue_script($handle);
}
