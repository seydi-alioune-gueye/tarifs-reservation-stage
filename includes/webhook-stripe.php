<?php

// ------------------------------------------------------
// 📦 Chargement de WordPress et des dépendances Stripe
// ------------------------------------------------------
// Permet d'utiliser les fonctions WordPress (wp_insert_post, get_posts, etc.)
require_once __DIR__ . '/../../../../wp-load.php';

// Charge l'autoloader Composer pour le SDK Stripe
require_once TRS_PLUGIN_PATH . 'vendor/autoload.php';

// Charge la configuration Stripe (clés API, secrets de webhook)
require_once TRS_PLUGIN_PATH . 'includes/stripe-config.php';

// ------------------------------------------------------
// 🎯 Fonction de gestion du webhook Stripe
// ------------------------------------------------------
function trs_handle_stripe_webhook() {

    // On traite uniquement les requêtes POST contenant une signature Stripe
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['HTTP_STRIPE_SIGNATURE'])) {
        
        // Récupération brute du contenu JSON envoyé par Stripe
        $payload = @file_get_contents('php://input');

        // Signature envoyée par Stripe (pour vérifier l'authenticité)
        $sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

        try {
            // Vérifie que le webhook vient bien de Stripe
            $event = \Stripe\Webhook::constructEvent(
                $payload,                 // Corps de la requête
                $sig_header,              // Signature
                STRIPE_ENDPOINT_SECRET // Clé secrète du webhook définie dans stripe-config.php
            );

            // ✅ Cas : paiement Stripe réussi
            if ($event->type === 'checkout.session.completed') {

                // Récupération de la session de paiement
                $session = $event->data->object;
                
                // On cherche la réservation associée à cet ID de session
                $reservation = get_posts([
                    'post_type'      => 'reservation_stage',
                    'meta_key'       => 'stripe_session_id',
                    'meta_value'     => $session->id,
                    'posts_per_page' => 1
                ]);

                // Si on trouve la réservation, on met à jour le statut
                if (!empty($reservation)) {
                    update_post_meta($reservation[0]->ID, 'statut', 'payé');
                }
            }

            // Répond 200 à Stripe pour indiquer que le webhook a bien été traité
            http_response_code(200);
            exit();

        } catch (Exception $e) {
            // En cas d'erreur, log du message et réponse 400 à Stripe
            error_log('Erreur webhook: ' . $e->getMessage());
            http_response_code(400);
            exit();
        }
    }
}

// On attache la fonction au hook init pour qu'elle soit déclenchée à chaque requête
add_action('init', 'trs_handle_stripe_webhook');

// ------------------------------------------------------
// 📜 Shortcode : [confirmation_paiement_stage]
// ------------------------------------------------------
// Permet d'afficher une confirmation visuelle après un paiement réussi.
add_shortcode('confirmation_paiement_stage', function () {

    // Vérifie que l'URL contient bien un session_id
    if (empty($_GET['session_id'])) 
        return "<p style='color:red;'>❌ Session ID manquant.</p>";

    // Définit la clé secrète Stripe (serveur)
    \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

    try {
        // Récupère la session Stripe à partir de l'ID passé en URL
        $session = \Stripe\Checkout\Session::retrieve($_GET['session_id']);

        // ✅ Paiement confirmé
        if ($session->payment_status === 'paid') {

            // On retrouve la réservation correspondante dans WordPress
            $reservation = get_posts([
                'post_type'      => 'reservation_stage',
                'meta_key'       => 'stripe_session_id',
                'meta_value'     => $session->id,
                'posts_per_page' => 1
            ]);

            if (!empty($reservation)) {
                $res_id = $reservation[0]->ID;

                // On met à jour le statut de la réservation
                update_post_meta($res_id, 'statut', 'payé');

                // ------------------------------------------------------
                // 📋 Récupération des informations de la réservation
                // ------------------------------------------------------
                $nom      = get_post_meta($res_id, 'nom_parent_stage', true);
                $email    = get_post_meta($res_id, 'email_parent_stage', true);
                $civilite = get_post_meta($res_id, 'field_992fa28', true);
                $montant  = get_post_meta($res_id, 'montant_admin', true);
                $stage    = get_post_meta($res_id, 'field_133d633', true);
                $classe   = get_post_meta($res_id, 'field_10ffcf9', true);

                // Si aucun montant admin, on prend le montant envoyé par le formulaire
                if (!$montant) 
                    $montant = get_post_meta($res_id, 'field_7aab660', true);

                $titre = get_the_title($res_id);
                $date  = get_the_date('d/m/Y à H\hi', $res_id);

                // ------------------------------------------------------
                // ✉️ Préparation et envoi des e-mails de confirmation
                // ------------------------------------------------------
                $sujet_client = "Confirmation de votre paiement de stage";
                $message_client = "
                    Bonjour $civilite $nom,<br><br>
                    Nous confirmons la réception de votre paiement pour le stage <strong>$stage</strong>, niveau <strong>$classe </strong>.<br>
                    <ul>
                        <li><strong>Montant :</strong> $montant </li>
                        <li><strong>Date :</strong> $date</li>
                    </ul>
                    Bien cordialement,<br>
                    L’équipe Cours Augustin
                ";

                $sujet_admin = "Nouveau paiement reçu – Stage";
                $message_admin = "
                    Paiement reçu de <strong>$civilite $nom</strong><br>
                    <ul>
                        <li>Email : $email</li>
                        <li>Montant : $montant </li>
                        <li>Date : $date</li>
                        <li>Stage : $stage</li>
                        <li>Niveau : $classe</li>
                    </ul>
                    Bien cordialement,<br>
                    L’équipe Cours Augustin
                ";

                // On évite les doublons d'envoi grâce au meta 'confirmation_envoyee'
                if (!get_post_meta($res_id, 'confirmation_envoyee', true)) {
                    
                    // Envoi des e-mails (fonction personnalisée ou wp_mail)
                    envoyer_email_confirmation($email, $sujet_client, $message_client);
                    envoyer_email_confirmation('contact@cours-augustin.com', $sujet_admin, $message_admin);
                    
                    // On marque la confirmation comme envoyée
                    update_post_meta($res_id, 'confirmation_envoyee', '1');
                }

                // ------------------------------------------------------
                // 🎨 Affichage du message visuel de confirmation
                // ------------------------------------------------------
                ob_start();
                ?>
                <div class="confirmation-paiement" style="max-width:600px;margin:40px auto;padding:20px;border:1px solid #ccc;background:#fff;color:#000;border-radius:8px;font-family:sans-serif;">
                    <h2 style="text-align:center;color:green;">✅ Paiement validé</h2>
                    <p>Merci <strong><?= esc_html($civilite) ?> <?= esc_html($nom) ?></strong>,</p>
                    <p>Votre paiement pour le stage <strong>"<?= esc_html($stage) ?>"</strong> a été validé avec succès.</p>
                    <ul style="line-height:1.6;">
                        <li><strong>📧 Email :</strong> <?= esc_html($email) ?></li>
                        <li><strong>📅 Date :</strong> <?= esc_html($date) ?></li>
                        <li><strong>💰 Montant :</strong> <?= esc_html($montant) ?></li>
                    </ul>
                    <div style="text-align:center;margin-top:20px;">
                        <a href="<?= esc_url(home_url()) ?>" role="button" style="display:inline-block;padding:10px 20px;background:#000;color:#fff;border-radius:5px;text-decoration:none;">Retour à l'accueil</a>
                    </div>
                </div>
                <?php
                return ob_get_clean();
            }

            // Cas où la réservation n'est pas trouvée
            return "<p style='color:orange;'>⚠️ Réservation non trouvée.</p>";
        }

        // Si le paiement n'est pas encore confirmé
        return "<p style='color:#999;'>⏳ Paiement en attente de confirmation...</p>";

    } catch (Exception $e) {
        // Gestion d'erreur Stripe
        return "<p style='color:red;'>❌ Erreur Stripe : " . esc_html($e->getMessage()) . "</p>";
    }
});
