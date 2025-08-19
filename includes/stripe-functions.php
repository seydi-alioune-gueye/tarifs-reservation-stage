<?php

// ------------------------------------------------------
// 📦 Inclusion de l'autoloader de Composer
// ------------------------------------------------------
// Cela permet de charger automatiquement les classes nécessaires, 
// notamment celles du SDK Stripe installé via Composer.
require_once __DIR__ . '/../vendor/autoload.php';

// ------------------------------------------------------
// 🏷 Importation des classes Stripe utilisées
// ------------------------------------------------------
use Stripe\Stripe;
use Stripe\Checkout\Session;

/**
 * Génère un lien de paiement Stripe Checkout pour une réservation de stage.
 *
 * @param float  $montant  Montant en euros.
 * @param string $email    Email du client.
 * @param string $nom      Nom du client (pour afficher dans Stripe).
 * @param int    $post_id  ID du post correspondant à la réservation.
 * @return string|false    URL de paiement Stripe ou false en cas d'erreur.
 */
function trs_generer_lien_paiement_stripe($montant, $email, $nom, $post_id) {

    // ✅ Vérifie si la constante de clé secrète est définie
    if (!defined('STRIPE_SECRET_KEY')) {
        error_log("STRIPE_SECRET_KEY non définie.");
        return false; // On arrête si la clé n'est pas configurée.
    }

    Stripe::setApiKey(STRIPE_SECRET_KEY);

    try {
        // ------------------------------------------------------
        // 🛒 Création de la session Stripe Checkout
        // ------------------------------------------------------
        $session = Session::create([
            'payment_method_types' => ['card'], // Moyens de paiement acceptés
            'line_items' => [[
                'price_data' => [
                    'currency' => 'eur', // Devise
                    'product_data' => [
                        'name' => 'Paiement stage pour ' . $nom, // Nom affiché dans Stripe
                    ],
                    // Stripe demande les prix en centimes (ex: 1000 = 10,00€)
                    'unit_amount' => intval($montant * 100),
                ],
                'quantity' => 1, // Une seule ligne de commande
            ]],
            'mode' => 'payment', // Mode paiement unique (pas d'abonnement)
            'customer_email' => $email, // Email pré-rempli dans Stripe
            // URL où Stripe redirige après un paiement réussi
            'success_url' => site_url('/merci/?session_id={CHECKOUT_SESSION_ID}'),
            // URL où Stripe redirige si l'utilisateur annule
            'cancel_url' => site_url('/reservation-annulee'),
            'metadata' => [
                // Stockage de l'ID de la réservation dans Stripe pour retrouver la commande
                'reservation_id' => $post_id,
            ],
        ]);

        // 💾 On sauvegarde l'ID de session Stripe dans les métadonnées du post
        update_post_meta($post_id, 'stripe_session_id', $session->id);

        // 🔗 Retourne l'URL de paiement Stripe
        return $session->url;

    } catch (Exception $e) {
        // 📜 Log de l'erreur en cas d'échec
        error_log('Erreur Stripe Checkout: ' . $e->getMessage());
        return false;
    }
}
