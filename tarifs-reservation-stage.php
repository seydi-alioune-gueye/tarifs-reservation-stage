<?php
/*
Plugin Name: Gestion Réservation Stage
Description: Gestion complète des tarifs pour les stages (ajout, modification, suppression, affichage frontend).
Version: 1.0
Author: Alioune GUEYE
Text Domain: tarifs-reservation-stage
*/

// ------------------------------------------------------
// 🔒 Sécurité : empêcher un accès direct au fichier
// ------------------------------------------------------
if (!defined('ABSPATH')) {
    exit; // Stoppe l'exécution si le fichier est appelé directement
}

// ------------------------------------------------------
// 📍 Définition des constantes globales du plugin
// ------------------------------------------------------
define('TRS_PLUGIN_PATH', plugin_dir_path(__FILE__)); // Chemin physique vers le plugin
define('TRS_PLUGIN_URL', plugin_dir_url(__FILE__)); // URL vers le plugin

// ------------------------------------------------------
// 📦 Chargement de l'autoloader Composer
// ------------------------------------------------------
require_once __DIR__ . '/vendor/autoload.php';

// ------------------------------------------------------
// 📂 Inclusion des fichiers principaux du plugin
// ------------------------------------------------------
require_once plugin_dir_path(__FILE__) . 'includes/admin-page.php';       // Interface d'admin pour gérer les tarifs
require_once plugin_dir_path(__FILE__) . 'includes/frontend.php';         // Affichage côté visiteur
require_once plugin_dir_path(__FILE__) . 'includes/cpt-reservation.php';  // Définition du custom post type "reservation_stage"
require_once plugin_dir_path(__FILE__) . 'includes/form-handler.php';     // Traitement des formulaires
require_once plugin_dir_path(__FILE__) . 'includes/admin-columns.php';    // Colonnes personnalisées dans l’admin
require_once plugin_dir_path(__FILE__) . 'includes/stripe-functions.php'; // Fonctions Stripe
require_once plugin_dir_path(__FILE__) . 'includes/webhook-stripe.php';   // Webhook Stripe

// ------------------------------------------------------
// 🗄 Création de la table tarifs à l’activation du plugin
// ------------------------------------------------------
register_activation_hook(__FILE__, 'trs_creer_table_tarifs');

function trs_creer_table_tarifs() {
    global $wpdb;

    // Nom de la table (avec préfixe WordPress)
    $table_name = $wpdb->prefix . 'tarifs';

    // Charset/Collation identique à celui de WP
    $charset_collate = $wpdb->get_charset_collate();

    // SQL pour créer la table si elle n'existe pas déjà
    $sql = "CREATE TABLE $table_name (
        id INT NOT NULL AUTO_INCREMENT,
        classe VARCHAR(50) NOT NULL,    -- Niveau/Classe (ex: Terminale, 3ème)
        stage VARCHAR(100) NOT NULL,    -- Nom du stage
        prix DECIMAL(10,2) NOT NULL,    -- Prix en euros
        PRIMARY KEY (id),
        UNIQUE KEY unique_tarif (classe, stage) -- Empêche doublon classe + stage
    ) $charset_collate;";

    // Fonction WordPress qui crée ou met à jour une table
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
