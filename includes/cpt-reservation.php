<?php

// Lie la fonction 'trs_register_post_type_reservation' à l'action 'init' de WordPress.
// Cela veut dire que la fonction sera exécutée au moment de l'initialisation de WordPress.
add_action('init', 'trs_register_post_type_reservation');

/**
 * Déclare un Custom Post Type (CPT) nommé "reservation_stage".
 * Ce CPT permet de gérer les réservations de stages dans l'interface d'administration WordPress.
 */
function trs_register_post_type_reservation() {
    // Fonction WordPress qui enregistre un nouveau type de contenu personnalisé.
    register_post_type('reservation_stage', [
        
        // Tableau des étiquettes utilisées dans l'interface d'administration.
        'labels' => [
            'name' => 'Réservations Stages',                // Nom général du CPT, affiché dans le menu admin.
            'singular_name' => 'Réservations Stages',       // Nom singulier du CPT.
            'add_new_item' => 'Ajouter une réservation',    // Texte du bouton/lien pour ajouter un nouvel élément.
            'edit_item' => 'Modifier la réservation',       // Texte pour modifier un élément existant.
            'new_item' => 'Nouvelle réservation',           // Texte pour créer une nouvelle entrée.
            'view_item' => 'Voir la réservation',           // Texte pour voir un élément.
            'search_items' => 'Rechercher des réservations',// Texte pour rechercher dans ce CPT.
            'not_found' => 'Aucune réservation trouvée',    // Message affiché si aucun résultat trouvé.
        ],

        // 'public' => false signifie que ce type de contenu n'est pas accessible depuis le front-office du site.
        'public' => false,

        // 'show_ui' => true permet d'afficher ce type de contenu dans l'administration WordPress.
        'show_ui' => true,

        // Type de capacités utilisé : ici 'post', ce qui donne les mêmes permissions que pour les articles classiques.
        'capability_type' => 'post', 

        // Icône du menu (Dashicons). Ici, une icône de calendrier.
        'menu_icon' => 'dashicons-calendar-alt',

        // Liste des fonctionnalités supportées par ce CPT. Ici, uniquement le champ "titre".
        'supports' => ['title'],

        // Position de ce CPT dans le menu de l'administration (8 le place après les pages et avant les commentaires).
        'menu_position' => 8,
    ]);
}
