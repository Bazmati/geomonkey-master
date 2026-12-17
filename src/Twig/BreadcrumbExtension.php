<?php

namespace App\Twig;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Fil d'Ariane automatique : la hiérarchie des pages est définie UNE fois
 * dans PARENTS (route enfant => route parent). Le template appelle juste
 * {{ breadcrumb() }} sans argument ; l'extension lit la route courante et
 * remonte la chaîne. Une nouvelle page = une ligne dans PARENTS.
 *
 * i18n Lot 2c : les libellés des routes FRONT sont traduits via le catalogue
 * (clés nav.*). Les libellés du backoffice restent en français (hors périmètre
 * tant que l'app n'est pas multi-assos). Les libellés d'entités (titre d'un
 * événement, nom d'un tag...) viennent de la base et ne sont pas traduits.
 */
class BreadcrumbExtension extends AbstractExtension
{
    /**
     * Hiérarchie : 'route_enfant' => 'route_parent'.
     * La page d'accueil (racine) n'y figure pas.
     */
    private const PARENTS = [
        // Front — blog
        'app_blog_index'    => 'app_home',
        'app_blog_category' => 'app_blog_index',
        'app_blog_tag'      => 'app_blog_index',
        'app_blog_show'     => 'app_blog_index',
        // Front — événements
        'app_event_index'   => 'app_home',
        'app_event_show'    => 'app_event_index',
        // Front — autres pages
        'app_gallery_index'       => 'app_home',
        'app_presentation_index'  => 'app_home',
        'app_membership_register' => 'app_home',
        
        // ========== ADMIN SECTION ==========
        
        // Dashboard
        'app_admin_dashboard' => null,
        
        // Admin — blog (préfixe app_admin_blog_*)
        'app_admin_blog_index'        => 'app_admin_dashboard',
        'app_admin_blog_new'          => 'app_admin_blog_index',
        'app_admin_blog_edit'         => 'app_admin_blog_index',
        'app_admin_blog_delete'       => 'app_admin_blog_index',
        'app_admin_blog_toggle_publish' => 'app_admin_blog_index',
        
        // Admin — blog categories (préfixe admin_blog_category_*)
        'admin_blog_category_index'   => 'app_admin_blog_index',
        'admin_blog_category_new'     => 'admin_blog_category_index',
        'admin_blog_category_edit'    => 'admin_blog_category_index',
        'admin_blog_category_delete'  => 'admin_blog_category_index',
        
        // Admin — blog tags (préfixe admin_blog_tag_*)
        'admin_blog_tag_index'        => 'app_admin_blog_index',
        'admin_blog_tag_new'          => 'admin_blog_tag_index',
        'admin_blog_tag_edit'         => 'admin_blog_tag_index',
        'admin_blog_tag_delete'       => 'admin_blog_tag_index',
        
        // Admin — événements (préfixe admin_events_*)
        'admin_events_index'         => 'app_admin_dashboard',
        'admin_events_new'           => 'admin_events_index',
        'admin_events_edit'          => 'admin_events_index',
        'admin_events_delete'        => 'admin_events_index',
        'admin_events_toggle_publish' => 'admin_events_index',
        'admin_events_participants'  => 'admin_events_index',
        'admin_events_participant_attended'  => 'admin_events_participants',
        'admin_events_participant_remove'   => 'admin_events_participants',
        
        // Admin — event categories (préfixe admin_event_category_*)
        'admin_event_category_index'  => 'admin_events_index',
        'admin_event_category_new'    => 'admin_event_category_index',
        'admin_event_category_edit'   => 'admin_event_category_index',
        'admin_event_category_delete' => 'admin_event_category_index',
        
        // Admin — event tags (préfixe admin_event_tag_*)
        'admin_event_tag_index'       => 'admin_events_index',
        'admin_event_tag_new'         => 'admin_event_tag_index',
        'admin_event_tag_edit'        => 'admin_event_tag_index',
        'admin_event_tag_delete'      => 'admin_event_tag_index',
        
        // Admin — galerie
        'app_admin_gallery_image_index'      => 'app_admin_dashboard',
        'app_admin_gallery_image_new'        => 'app_admin_gallery_image_index',
        'app_admin_gallery_image_edit'       => 'app_admin_gallery_image_index',
        'app_admin_gallery_image_delete'     => 'app_admin_gallery_image_index',
        'app_admin_gallery_image_publish'    => 'app_admin_gallery_image_index',
        'app_admin_gallery_image_withdraw_consent' => 'app_admin_gallery_image_index',
        
        // Admin — adhésions
        'app_admin_membership_requests'      => 'app_admin_dashboard',
        'app_admin_membership_validate'      => 'app_admin_membership_requests',
        'app_admin_membership_list'          => 'app_admin_dashboard',
        'app_admin_membership_offline'       => 'app_admin_membership_list',
        'app_admin_membership_fee_index'     => 'app_admin_dashboard',
        'app_admin_membership_fee_edit'      => 'app_admin_membership_fee_index',
        
        // Admin — présentation
        'app_admin_presentation_index'      => 'app_admin_dashboard',
        'app_admin_presentation_new'        => 'app_admin_presentation_index',
        'app_admin_presentation_edit'       => 'app_admin_presentation_index',
        'app_admin_presentation_delete'      => 'app_admin_presentation_index',
        'app_admin_presentation_toggle_active' => 'app_admin_presentation_index',
        
        // Admin — utilisateurs
        'app_admin_user_index'               => 'app_admin_dashboard',
        'app_admin_user_new'                 => 'app_admin_user_index',
        'app_admin_user_edit'                => 'app_admin_user_index',
        'app_admin_user_delete'              => 'app_admin_user_index',
        
        // Admin — dons
        'app_admin_donation_index'           => 'app_admin_dashboard',
        'app_admin_donation_offline'         => 'app_admin_donation_index',
        
        // Admin — messages
        'app_admin_message_index'            => 'app_admin_dashboard',
        'app_admin_message_compose'          => 'app_admin_message_index',
        'app_admin_message_show'             => 'app_admin_message_index',
        
        // Admin — projets
        'admin_projects_index'               => 'app_admin_dashboard',
        'admin_projects_new'                 => 'admin_projects_index',
        'admin_projects_edit'                => 'admin_projects_index',
        'admin_projects_delete'              => 'admin_projects_index',
        'admin_projects_toggle_publish'      => 'admin_projects_index',
        'admin_projects_tasks'               => 'admin_projects_index',
        'admin_projects_task_new'            => 'admin_projects_tasks',
        'admin_projects_task_edit'           => 'admin_projects_tasks',
        'admin_projects_task_delete'         => 'admin_projects_tasks',
        'admin_projects_task_document_delete' => 'admin_projects_tasks',
        'admin_projects_task_document_download' => 'admin_projects_tasks',
        
        // Admin — export
        'app_admin_export_users'             => 'app_admin_dashboard',
        'app_admin_export_memberships'       => 'app_admin_dashboard',
        'app_admin_export_event_participants' => 'app_admin_dashboard',
        'app_admin_export_donations'         => 'app_admin_dashboard',
        
        // Admin — social
        'app_admin_social_index'              => 'app_admin_dashboard',
        'app_admin_social_external_id'       => 'app_admin_social_index',
        'app_admin_social_toggle'            => 'app_admin_social_index',
        'app_admin_social_toggle_auto'       => 'app_admin_social_index',
        
        // Admin — search
        'app_admin_search'                    => 'app_admin_dashboard',
    ];

    /**
     * Libellés statiques FR (backoffice et routes sans clé i18n).
     */
    private const LABELS = [
        'app_admin_dashboard'     => 'Backoffice',
        
        // Admin — blog (app_admin_blog_*)
        'app_admin_blog_index'      => 'Articles',
        'app_admin_blog_new'       => 'Créer un article',
        'app_admin_blog_edit'      => 'Modifier l\'article',
        'app_admin_blog_delete'    => 'Supprimer l\'article',
        'app_admin_blog_toggle_publish' => 'Publier/Dépublier',
        
        // Admin — blog categories (admin_blog_category_*)
        'admin_blog_category_index' => 'Catégories',
        'admin_blog_category_new'   => 'Nouvelle catégorie',
        'admin_blog_category_edit'  => 'Modifier la catégorie',
        'admin_blog_category_delete' => 'Supprimer la catégorie',
        
        // Admin — blog tags (admin_blog_tag_*)
        'admin_blog_tag_index' => 'Tags',
        'admin_blog_tag_new'   => 'Nouveau tag',
        'admin_blog_tag_edit'  => 'Modifier le tag',
        'admin_blog_tag_delete' => 'Supprimer le tag',
        
        // Admin — événements (admin_events_*)
        'admin_events_index'         => 'Événements',
        'admin_events_new'           => 'Nouvel événement',
        'admin_events_edit'          => 'Modifier l\'événement',
        'admin_events_delete'        => 'Supprimer l\'événement',
        'admin_events_toggle_publish' => 'Publier/Dépublier',
        'admin_events_participants'  => 'Participants',
        'admin_events_participant_attended'  => 'Présence',
        'admin_events_participant_remove'   => 'Retirer',
        
        // Admin — event categories (admin_event_category_*)
        'admin_event_category_index'  => 'Catégories d\'événements',
        'admin_event_category_new'    => 'Nouvelle catégorie',
        'admin_event_category_edit'   => 'Modifier la catégorie',
        'admin_event_category_delete' => 'Supprimer',
        
        // Admin — event tags (admin_event_tag_*)
        'admin_event_tag_index'       => 'Tags d\'événements',
        'admin_event_tag_new'         => 'Nouveau tag',
        'admin_event_tag_edit'        => 'Modifier le tag',
        'admin_event_tag_delete'      => 'Supprimer',
        
        // Admin — galerie
        'app_admin_gallery_image_index'      => 'Galerie',
        'app_admin_gallery_image_new'        => 'Ajouter une image',
        'app_admin_gallery_image_edit'       => 'Modifier l\'image',
        'app_admin_gallery_image_delete'     => 'Supprimer',
        'app_admin_gallery_image_publish'    => 'Publier',
        'app_admin_gallery_image_withdraw_consent' => 'Retirer le consentement',
        
        // Admin — adhésions
        'app_admin_membership_requests'      => 'Demandes d\'adhésion',
        'app_admin_membership_validate'      => 'Valider',
        'app_admin_membership_list'          => 'Liste des adhésions',
        'app_admin_membership_offline'       => 'Adhésion hors ligne',
        'app_admin_membership_fee_index'     => 'Cotisations',
        'app_admin_membership_fee_edit'      => 'Modifier la cotisation',
        
        // Admin — présentation
        'app_admin_presentation_index'      => 'Pages de présentation',
        'app_admin_presentation_new'        => 'Nouvelle page',
        'app_admin_presentation_edit'       => 'Modifier la page',
        'app_admin_presentation_delete'      => 'Supprimer',
        'app_admin_presentation_toggle_active' => 'Activer/Désactiver',
        
        // Admin — utilisateurs
        'app_admin_user_index'               => 'Utilisateurs',
        'app_admin_user_new'                 => 'Nouvel utilisateur',
        'app_admin_user_edit'                => 'Modifier l\'utilisateur',
        'app_admin_user_delete'              => 'Supprimer',
        
        // Admin — dons
        'app_admin_donation_index'           => 'Dons',
        'app_admin_donation_offline'         => 'Don hors ligne',
        
        // Admin — messages
        'app_admin_message_index'            => 'Messagerie',
        'app_admin_message_compose'          => 'Nouveau message',
        'app_admin_message_show'             => 'Voir le message',
        
        // Admin — projets
        'admin_projects_index'               => 'Projets',
        'admin_projects_new'                 => 'Nouveau projet',
        'admin_projects_edit'                => 'Modifier le projet',
        'admin_projects_delete'              => 'Supprimer',
        'admin_projects_toggle_publish'      => 'Publier/Dépublier',
        'admin_projects_tasks'               => 'Tâches',
        'admin_projects_task_new'            => 'Nouvelle tâche',
        'admin_projects_task_edit'           => 'Modifier la tâche',
        'admin_projects_task_delete'         => 'Supprimer',
        'admin_projects_task_document_delete' => 'Supprimer le document',
        'admin_projects_task_document_download' => 'Télécharger',
        
        // Admin — export
        'app_admin_export_users'             => 'Export utilisateurs',
        'app_admin_export_memberships'       => 'Export adhésions',
        'app_admin_export_event_participants' => 'Export participants',
        'app_admin_export_donations'         => 'Export dons',
        
        // Admin — social
        'app_admin_social_index'              => 'Réseaux sociaux',
        'app_admin_social_external_id'       => 'ID externe',
        'app_admin_social_toggle'            => 'Activer/Désactiver',
        'app_admin_social_toggle_auto'       => 'Auto',
        
        // Admin — search
        'app_admin_search'                    => 'Recherche',
    ];

    /**
     * Libellés des routes FRONT : traduits via le catalogue (clés nav.*).
     */
    private const FRONT_LABEL_KEYS = [
        'app_home'                => 'nav.home',
        'app_blog_index'          => 'nav.blog',
        'app_event_index'         => 'nav.events',
        'app_gallery_index'       => 'nav.gallery',
        'app_presentation_index'  => 'nav.presentation',
        'app_membership_register' => 'nav.join',
    ];

    public function __construct(
        private RequestStack $requestStack,
        private UrlGeneratorInterface $urlGenerator,
        private TranslatorInterface $translator,
    ) {}

    /**
     * Racine du fil : Accueil pour le front, Backoffice pour l'admin.
     */
    private function rootRoute(string $route): string
    {
        return str_starts_with($route, 'app_admin_') || str_starts_with($route, 'admin_')
            ? 'app_admin_dashboard'
            : 'app_home';
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('breadcrumb', [$this, 'buildBreadcrumb'], [
                'needs_environment' => true,
                'is_safe' => ['html'],
            ]),
        ];
    }

    /**
     * Libellé d'une route : traduit pour le front, statique FR pour l'admin.
     */
    private function labelFor(string $route): string
    {
        if (isset(self::FRONT_LABEL_KEYS[$route])) {
            return $this->translator->trans(self::FRONT_LABEL_KEYS[$route]);
        }

        return self::LABELS[$route] ?? $route;
    }

    /**
     * @param array{label?: string} $override  libellé de la page courante si différent
     */
    public function buildBreadcrumb(\Twig\Environment $twig, array $override = []): string
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request === null) {
            return '';
        }

        $route = $request->attributes->get('_route');
        if ($route === null || $route === 'app_home') {
            return '';
        }

        $root = $this->rootRoute($route);

        // Remonte la chaîne enfant => parent => … => Accueil (une seule fois)
        $chain = [];
        $current = $route;
        $guard = 0;
        while ($current !== null && $guard++ < 10) {
            $chain[] = $current;
            if ($current === $root || $current === 'app_home') {
                break;
            }
            $parent = self::PARENTS[$current] ?? null;
            // Sans parent déclaré : on rattache à la racine du contexte,
            // jamais à app_home depuis l'admin.
            $current = $parent ?? $root;
        }

        $items = [];
        foreach (array_reverse($chain) as $i => $r) {
            $isLast = $i === count($chain) - 1;

            if ($isLast) {
                // Page courante : JAMAIS d'URL générée. Libellé par ordre de priorité :
                // override passé au template > entité dans les attributs > libellé statique.
                $label = $override['label']
                    ?? $this->entityLabel($request)
                    ?? $this->labelFor($r);
                $items[] = ['label' => $label, 'url' => null];
                continue;
            }

            // Pages parentes : URL générée, en tolérant les routes à paramètres
            // (si un parent a besoin de paramètres, il devient non cliquable).
            try {
                $url = $this->urlGenerator->generate($r);
            } catch (\Throwable) {
                $url = null;
            }
            $items[] = ['label' => $this->labelFor($r), 'url' => $url];
        }

        return $twig->render('partials/_breadcrumb.html.twig', ['items' => $items]);
    }

    /**
     * Cherche une entité "labelisable" dans les attributs de la requête
     * (contrôleurs qui utilisent ParamConverter / MapEntity).
     */
    private function entityLabel(\Symfony\Component\HttpFoundation\Request $request): ?string
    {
        foreach (['event', 'post', 'category', 'tag', 'blogPost'] as $key) {
            $attr = $request->attributes->get($key);
            if (is_object($attr) && method_exists($attr, '__toString')) {
                return (string) $attr;
            }
        }

        return null;
    }
}
