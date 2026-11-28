import { Controller } from '@hotwired/stimulus';

/*
 * Filtrage du planning par catégorie (sans rechargement de page).
 * Les 7 colonnes (jours) restent toujours visibles ; seules les mini-cards
 * de cours sont masquées ou affichées selon le bouton actif.
 */
export default class extends Controller {
    static targets = ['bouton', 'cours'];

    connect() {
        // "Tous" (premier bouton) est actif par défaut.
        this.activer(this.boutonTargets[0]);
    }

    filtrer(event) {
        const bouton = event.currentTarget;
        const categorie = bouton.dataset.categorie;

        this.coursTargets.forEach((carte) => {
            const visible = categorie === 'tous' || carte.dataset.categorie === categorie;
            carte.classList.toggle('d-none', !visible);
        });

        this.activer(bouton);
    }

    activer(boutonActif) {
        this.boutonTargets.forEach((bouton) => {
            bouton.classList.toggle('active', bouton === boutonActif);
        });
    }
}
