import './stimulus_bootstrap.js';
import './vendor/bootstrap/js/bootstrap.bundle.min.js'; 


// ----- Modales : sortie du contexte d'empilage -----
// Les modales imbriquées dans des conteneurs animés (gmFadeUp en fill-mode
// "both") sont piégées dans un stacking context : le backdrop (z-index 1050)
// se retrouve au-dessus de la modale (z-index 1055). On déplace la modale
// sous <body> juste avant l'affichage, comme recommandé par Bootstrap.
document.addEventListener('show.bs.modal', (event) => {
    const modal = event.target;
    if (modal instanceof HTMLElement && modal.parentElement !== document.body) {
        document.body.appendChild(modal);
    }
});

console.log('This log comes from assets/app.js - welcome to AssetMapper! 🎉');
// ----- Dashboard : count-up des cartes stats -----
document.addEventListener('DOMContentLoaded', () => {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('.stat-value[data-count], .home-stat-value[data-count]').forEach((el) => {
        const target = parseInt(el.dataset.count, 10) || 0;
        if (reduceMotion) { el.textContent = target; return; }
        const duration = 600;
        const start = performance.now();
        const step = (now) => {
            const p = Math.min((now - start) / duration, 1);
            el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    });
});

// ============================================================
// ----- Chargement global : overlay spinner après 1 seconde -----
// Règle : toute action (soumission de formulaire, navigation Turbo,
// soumission dans un frame) silencieuse pendant plus de 1 s fait
// apparaître un overlay plein écran (spinner + message). Il bloque
// aussi les clics, donc l'anti double-soumission est gratuit.
// Aucun JS dans les templates : tout vit ici, à l'écoute du document.
// ============================================================
(() => {
    const BUSY_DELAY_MS = 1000;
    let busyTimer = null;

    // Création paresseuse de l'overlay (une seule fois, jamais dans le DOM tant que inutile)
    const getOverlay = () => {
        let overlay = document.getElementById('gm-busy-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'gm-busy-overlay';
            overlay.setAttribute('aria-busy', 'true');
            overlay.innerHTML = `
                <div class="gm-busy-card">
                    <span class="gm-busy-spinner" aria-hidden="true"></span>
                    <span class="gm-busy-text">Traitement en cours…</span>
                </div>`;
            document.body.appendChild(overlay);
        }
        return overlay;
    };

    const startBusyTimer = () => {
        clearTimeout(busyTimer);
        busyTimer = setTimeout(() => {
            getOverlay().classList.add('gm-busy-visible');
        }, BUSY_DELAY_MS);
    };

    const stopBusy = () => {
        clearTimeout(busyTimer);
        const overlay = document.getElementById('gm-busy-overlay');
        if (overlay) overlay.classList.remove('gm-busy-visible');
    };

    // 1. Soumission de formulaire (capture : couvre aussi les forms ajoutés
    //    dynamiquement et les soumissions déclenchées par Turbo)
    document.addEventListener('submit', (event) => {
        if (event.target instanceof HTMLFormElement) {
            startBusyTimer();
        }
    }, true);

    // 2. Navigations Turbo (clics sur liens)
    document.addEventListener('turbo:visit', startBusyTimer);

    // 3. Fin de chargement, tous chemins confondus :
    //    - turbo:load : après chaque rendu Turbo (page complète)
    //    - turbo:frame-load : après chaque rendu de frame Turbo
    //    - turbo:before-cache : mise en cache avant nouvelle visite
    //    - pageshow : navigation classique (retour arrière, bfcache)
    document.addEventListener('turbo:load', stopBusy);
    document.addEventListener('turbo:frame-load', stopBusy);
    document.addEventListener('turbo:before-cache', stopBusy);
    window.addEventListener('pageshow', stopBusy);
})();