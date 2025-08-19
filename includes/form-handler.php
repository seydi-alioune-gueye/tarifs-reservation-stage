<?php

// ------------------------------------------------------
// 🔹 Hook Elementor Pro : lorsqu'un nouveau formulaire est soumis
// ------------------------------------------------------
// Ce hook est déclenché à chaque nouvelle soumission de formulaire Elementor Pro.
// On lui passe la fonction 'trs_enregistrer_reservation_elementor' en callback.
add_action('elementor_pro/forms/new_record', 'trs_enregistrer_reservation_elementor', 10, 2);

/**
 * Fonction déclenchée lors de la soumission d'un formulaire Elementor Pro.
 * Objectif : vérifier qu'il s'agit bien du formulaire "Réservation Stage"
 * et enregistrer les données comme un Custom Post Type "reservation_stage".
 */
function trs_enregistrer_reservation_elementor($record, $handler) {

    try {
        // Récupère le nom du formulaire soumis (paramétré dans Elementor).
        $form_name = $record->get_form_settings('form_name');

        // Vérifie que c'est bien le formulaire attendu.
        // IMPORTANT : le nom doit correspondre exactement au nom défini dans Elementor Pro.
        if ('Réservation Stage' !== $form_name) return;

        // Récupère tous les champs soumis par le formulaire.
        $raw_fields = $record->get('fields');
        $data = [];

        // Nettoie chaque valeur reçue pour éviter les failles XSS ou injections.
        foreach ($raw_fields as $id => $field) {
            $data[$id] = sanitize_text_field($field['value']);
        }

        // Enregistre la réservation dans WordPress.
        trs_enregistrer_reservation_dans_wp($data);

        return true; // Indique que tout s'est bien passé.
    }
    catch (Exception $e) {
        // En cas d'erreur, on log l'information dans error_log de PHP.
        error_log('Erreur Elementor : ' . $e->getMessage());
        return false; // Échec.
    }
}

// ------------------------------------------------------
// 🔹 Enregistrement de la réservation dans WordPress
// ------------------------------------------------------
function trs_enregistrer_reservation_dans_wp($data) {
    // Sécurité : s'assure que les champs essentiels sont remplis.
    if (empty($data['nom_parent_stage']) || empty($data['email_parent_stage']) || empty($data['telephone_parent_stage'])) return;

    // Création du Custom Post Type "reservation_stage".
    // Le titre est basé sur la civilité et le nom du parent.
    $post_id = wp_insert_post([
        'post_title' => 'Réservation de ' . $data['field_992fa28'] ." ". $data['nom_parent_stage'],
        'post_type' => 'reservation_stage',
        'post_status' => 'publish', // Publié immédiatement dans l'admin.
    ]);

    if ($post_id) {
        // Enregistre chaque champ reçu du formulaire dans les métadonnées du post.
        // Cela inclut les IDs de champ ACF (ex: field_10ffcf9).
        foreach ($data as $key => $value) {
            update_post_meta($post_id, $key, sanitize_text_field($value));
        }

        // Définit un statut par défaut pour la réservation.
        update_post_meta($post_id, 'statut', 'en_attente');

        // 🔎 Extraction des champs spécifiques (issus d'ACF ou autres).
        $classe    = $data['field_10ffcf9'] ?? '';
        $stage     = $data['field_133d633'] ?? '';
        $civilite  = $data['field_992fa28'] ?? '';
        $montant   = $data['field_7aab660'] ?? '';
        $dateDebut = $data['field_8ef9234'] ?? '';
        $dateFin   = $data['field_d9d2016'] ?? '';

        // ✉️ Récupère email et nom du parent pour traitement ultérieur.
        $email = $data['email_parent_stage'] ?? '';
        $nom   = $data['nom_parent_stage'] ?? '';

        // Indique qu'un lien Stripe doit être généré ultérieurement (par un admin).
        update_post_meta($post_id, 'stripe_url', 'à générer');
    }
}
