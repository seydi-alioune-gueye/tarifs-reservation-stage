<?php

// ------------------------------------------------------
// 🔹 Personnalisation des colonnes dans l’admin WordPress
// ------------------------------------------------------

// Ajoute / modifie les colonnes affichées dans la liste des réservations.
add_filter('manage_reservation_stage_posts_columns', 'trs_custom_columns');
function trs_custom_columns($columns) {
    // Supprime la colonne "date" par défaut (on la remet plus tard à la fin)
    unset($columns['date']);

    // Ajoute les nouvelles colonnes personnalisées
    $columns['email_parent'] = 'Email';  // Email parent
    $columns['telephone_parent'] = 'Téléphone'; // Telephone Parent
    $columns['classe'] = 'Classe'; // Classe élève
    $columns['stage'] = 'Stage'; // Stage élève
    $columns['statut'] = 'Statut'; // Statut paiement
    $columns['stripe_envoye'] = 'Paiement'; // Envoi du lien de paiement
    $columns['montant'] = 'Montant'; // Montant du stage
    $columns['dateDebut'] = 'Debut'; // Date début Stage
    $columns['dateFin'] = 'Fin'; // Date Fin Stage

    // On remet la colonne "Date" à la fin
    $columns['date'] = 'Date'; // Date d'enregistrement de la réservation

    return $columns;
}

// ------------------------------------------------------
// 🔹 Bouton d’action rapide dans la liste (envoyer lien Stripe)
// ------------------------------------------------------

// On attend que l’écran actuel soit connu
add_action('current_screen', function() {
    $screen = get_current_screen();
    // Si on est sur la liste des "reservation_stage"
    if ($screen && $screen->post_type === 'reservation_stage') {
        // On ajoute un bouton personnalisé dans les actions rapides
        add_filter('post_row_actions', 'trs_ajouter_bouton_stripe_action', 10, 2);
    }
});

function trs_ajouter_bouton_stripe_action($actions, $post) {
    if ($post->post_type === 'reservation_stage') {
        // Génère l’URL pour l’action "envoyer lien de paiement"
        $url = admin_url('admin-post.php?action=trs_envoyer_lien_paiement&id=' . $post->ID);

        // Ajoute le lien dans la liste des actions
        $actions['envoyer_stripe'] = '<a href="' . esc_url($url) . '">Envoyer lien de paiement</a>';

        // Log pour débogage (visible dans error_log)
       // error_log("Ajout bouton Stripe pour le post ID: " . $post->ID);
    }
    return $actions;
}

// ------------------------------------------------------
// 🔹 Contenu des colonnes personnalisées
// ------------------------------------------------------
add_action('manage_reservation_stage_posts_custom_column', 'trs_custom_column_content', 10, 2);
function trs_custom_column_content($column, $post_id) {
    switch ($column) {
        case 'email_parent':
            // Affiche l'email du parent
            echo esc_html(get_post_meta($post_id, 'email_parent_stage', true));
            break;

        case 'telephone_parent':
            // Affiche le téléphone du parent
            echo esc_html(get_post_meta($post_id, 'telephone_parent_stage', true));
            break;

        case 'classe':
            // Affiche la classe (stockée via un champ personnalisé)
            echo esc_html(get_post_meta($post_id, 'field_10ffcf9', true));
            break;

        case 'stage':
            // Affiche le nom du stage
            echo esc_html(get_post_meta($post_id, 'field_133d633', true));
            break;

        case 'statut':
            // Affiche le statut avec code couleur (Payé ou en attente)
            $statut = get_post_meta($post_id, 'statut', true);
            $color = $statut === 'payé' ? 'green' : ($statut === 'annulé' ? 'red' : 'orange');
            echo '<strong style="color:' . $color . '">' . ucfirst($statut) . '</strong>';
            break;

        case 'montant':
            // Affiche le montant depuis "montant_admin" si défini, sinon fallback sur le champ ACF
            if (metadata_exists('post', $post_id, 'montant_admin')) {
                $montant_admin = get_post_meta($post_id, 'montant_admin', true);
                echo esc_html($montant_admin . ' €');
            } else {
                echo esc_html(get_post_meta($post_id, 'field_7aab660', true));
            }
            break;

        case 'stripe_envoye':
            // Indique si le lien Stripe a été envoyé ou pas
            $sent = get_post_meta($post_id, 'stripe_envoye', true);
            if ($sent === 'oui') {
                echo '<span style="color:green; font-weight:bold;">Lien envoyé</span>';
            } else {
                echo '<span style="color:gray;">Non envoyé</span>';
            }
            break;

        case 'dateDebut':
            // Date de début du stage
            echo esc_html(get_post_meta($post_id, 'field_8ef9234', true));
            break;

        case 'dateFin':
            // Date de fin du stage
            echo esc_html(get_post_meta($post_id, 'field_d9d2016', true));
            break;
    }
}

// ------------------------------------------------------
// 🔹 Métabox pour définir le montant à facturer
// ------------------------------------------------------
add_action('add_meta_boxes', function() {
    add_meta_box(
        'trs_montant_stage', // ID interne
        'Montant à facturer (€)', // Titre affiché
        'trs_afficher_meta_box_montant_stage', // Fonction d'affichage
        'reservation_stage', // Type de contenu (post type)
        'side', // Position dans la colonne de droite
        'default' // Priorité
    );
});

function trs_afficher_meta_box_montant_stage($post) {
    // Sécurité nonce
    wp_nonce_field('trs_save_montant_stage_action', 'trs_save_montant_stage_nonce');

    // Récupère le montant défini par l’admin, sinon prend la valeur par défaut (ACF)
    $montant = get_post_meta($post->ID, 'montant_admin', true);
    if (!$montant) {
        $montant = get_post_meta($post->ID, 'field_7aab660', true);
    }

    // Champ de saisie HTML
    echo '<input type="number" name="montant_admin" step="0.01" min="0" value="' . esc_attr($montant) . '" style="width:100%;" />';
}

// ------------------------------------------------------
// 🔹 Sauvegarde du montant depuis la métabox
// ------------------------------------------------------
add_action('save_post_reservation_stage', function($post_id) {
    // Vérification du nonce
    if (!isset($_POST['trs_save_montant_stage_nonce']) || 
        !wp_verify_nonce($_POST['trs_save_montant_stage_nonce'], 'trs_save_montant_stage_action')) {
        return;
    }
    // Empêche la sauvegarde automatique de WordPress
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

    // Vérifie les permissions
    if (!current_user_can('edit_post', $post_id)) return;

    // Sauvegarde la valeur en base
    if (isset($_POST['montant_admin'])) {
        update_post_meta($post_id, 'montant_admin', floatval($_POST['montant_admin']));
    }
});

// ------------------------------------------------------
// 🔹 Action pour envoyer un lien Stripe par email
// ------------------------------------------------------
add_action('admin_post_trs_envoyer_lien_paiement', 'trs_envoyer_lien_paiement');
function trs_envoyer_lien_paiement() {
    $id = intval($_GET['id']);

    // Récupère les infos de la réservation
    $email = get_post_meta($id, 'email_parent_stage', true);
    $nom = get_post_meta($id, 'nom_parent_stage', true);
    $classe = get_post_meta($id, 'field_10ffcf9', true);
    $stage = get_post_meta($id, 'field_133d633', true);
    $civilite = get_post_meta($id, 'field_992fa28', true);

    // Récupère le montant prioritairement dans "montant_admin"
    $montant = floatval(get_post_meta($id, 'montant_admin', true));
    if (!$montant) {
        $montant = floatval(get_post_meta($id, 'field_7aab660', true));
    }

    // Si aucun montant → arrêt avec message
    if (!$montant) {
        wp_die("Aucun tarif trouvé.");
    }

    // Génère un lien de paiement Stripe
    $url = trs_generer_lien_paiement_stripe($montant, $email, $nom, $id);

    // Envoie l'email avec le lien
    $sent = wp_mail(
        $email,
        'Lien de paiement pour le stage',
        "Bonjour $civilite $nom,\n\nVoici votre lien de paiement : $url\n\nMerci de votre confiance,\nL'équipe Cours Augustin.",
        ['Content-Type: text/plain; charset=UTF-8']
    );

    // Marque le lien comme "envoyé"
    update_post_meta($id, 'stripe_envoye', 'oui');

    // En cas d'échec d'envoi
    if (!$sent) {
        error_log("Erreur lors de l'envoi de l'email Stripe à $email");
        wp_die("Erreur lors de l'envoi du mail.");
    }

    // Redirection vers la liste des réservations avec message de succès
    wp_redirect(admin_url('edit.php?post_type=reservation_stage&message=envoye'));
    exit;
}

