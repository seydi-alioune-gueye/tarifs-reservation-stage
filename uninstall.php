<?php
// 🔒 Sécurité : empêche que quelqu’un accède directement au fichier
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// 📂 Accès à la base de données WordPress
global $wpdb;

// 📋 Nom de la table tarifs (avec préfixe WP)
$table = $wpdb->prefix . 'tarifs';

// 🗑 Suppression de la table si elle existe
$wpdb->query("DROP TABLE IF EXISTS $table");
