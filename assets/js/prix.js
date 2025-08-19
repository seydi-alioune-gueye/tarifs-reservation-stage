// Exécuter le code uniquement lorsque tout le DOM est chargé
document.addEventListener("DOMContentLoaded", function () {
  // Récupération du bloc récapitulatif dans la page (affiché/masqué selon option admin)
  const recapBox = document.querySelector(".recap-elementor");

  // Récupération des champs du formulaire Elementor
  const classe = document.querySelector('[name="form_fields[field_10ffcf9]"]'); // Liste déroulante classe
  const stage = document.querySelector('[name="form_fields[field_133d633]"]'); // Liste déroulante stage
  const dateDebut = document.querySelector(
    '[name="form_fields[field_8ef9234]"]'
  ); // Date de début
  const dateFin = document.querySelector('[name="form_fields[field_d9d2016]"]'); // Date de fin
  const prixCache = document.querySelector(
    '[name="form_fields[field_7aab660]"]'
  ); // Champ caché pour stocker le prix

  // Chargement des paramètres envoyés par PHP via wp_localize_script
  // - afficherPrix : 1 (afficher) ou 0 (masquer)
  // - tarifs : objet avec tous les prix [classe][stage] => montant
  const settings =
    typeof window.trsStageSettings !== "undefined"
      ? window.trsStageSettings
      : { afficherPrix: 1, tarifs: {} };

  // Fonction de normalisation des textes (supprime accents, uniformise apostrophes, met en minuscules)
  // Cela permet de comparer les valeurs même si elles sont écrites différemment
  function norm(s) {
    return (s || "")
      .toString()
      .normalize("NFD") // Décompose les caractères accentués
      .replace(/[\u0300-\u036f]/g, "") // Supprime les diacritiques (accents)
      .replace(/[’‛‚‘']/g, "'") // Uniformise les apostrophes
      .replace(/\s+/g, " ") // Réduit les espaces multiples à un seul
      .trim() // Supprime les espaces au début et à la fin
      .toLowerCase(); // Convertit en minuscules
  }

  // Création d'un index des tarifs avec clés normalisées
  // → Permet de rechercher rapidement un prix à partir des valeurs choisies dans le formulaire
  const tarifsIndex = {};
  Object.keys(settings.tarifs || {}).forEach((classeKey) => {
    const c = norm(classeKey);
    tarifsIndex[c] = {};
    const stages = settings.tarifs[classeKey] || {};
    Object.keys(stages).forEach((stageKey) => {
      tarifsIndex[c][norm(stageKey)] = stages[stageKey];
    });
  });

  // Fonction utilitaire : retourne la valeur sélectionnée ou "Non sélectionné" si vide
  function getSelectedValue(field) {
    return field && field.value ? field.value : "Non sélectionné";
  }

  // Récupère le prix en fonction de la classe et du stage choisis
  function getPrice(classeValue, stageValue) {
    const c = norm(classeValue);
    const s = norm(stageValue);
    if (tarifsIndex[c] && typeof tarifsIndex[c][s] !== "undefined") {
      return tarifsIndex[c][s] + " €"; // Retourne le montant avec symbole €
    }
    return "Tarif non défini"; // Si aucune correspondance trouvée
  }

  // Met à jour le bloc récapitulatif à l'écran
  function updateRecap() {
    if (!recapBox) return; // Si pas de bloc récap, on arrête

    // Afficher ou masquer le bloc selon l’option admin
    recapBox.style.display = Number(settings.afficherPrix) === 1 ? "" : "none";

    // Récupération des valeurs actuelles du formulaire
    const classeValue = getSelectedValue(classe);
    const stageValue = getSelectedValue(stage);
    const dateValueDebut = getSelectedValue(dateDebut);
    const dateValueFin = getSelectedValue(dateFin);

    // Calcul du prix
    const price = getPrice(classeValue, stageValue);

    // Construction du HTML du récapitulatif
    recapBox.innerHTML = `
      <h3>Récapitulatif</h3>
      <p><strong>Classe :</strong> ${classeValue}</p>
      <p><strong>Stage :</strong> ${stageValue}</p>
      <p><strong>Date de début :</strong> ${dateValueDebut}</p>
      <p><strong>Date de fin :</strong> ${dateValueFin}</p>
      <p><strong>Prix :</strong> ${price}</p>
    `;

    // Remplit le champ caché du prix (utile pour traitement serveur)
    if (prixCache) {
      prixCache.value = price;
    }
  }

  // Premier affichage du récap au chargement
  updateRecap();

  // Ajout d'écouteurs d'événements sur les champs du formulaire
  // → Met à jour le récap dès qu'un champ change
  [classe, stage, dateDebut, dateFin].forEach((field) => {
    if (field) {
      field.addEventListener("input", updateRecap);
      field.addEventListener("change", updateRecap);
    }
  });
});
