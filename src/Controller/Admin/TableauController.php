<?php

namespace App\Controller\Admin;

use App\Entity\Page;
use App\Entity\TypePage;
use App\Repository\PageRepository;
use App\Service\Catalogue;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
final class TableauController extends AbstractDashboardController
{
    public function __construct(private PageRepository $pages, private Catalogue $catalogue)
    {
    }

    /** Le tableau de bord d'arrivée : l'état du contenu et du catalogue, d'un coup d'œil. */
    public function index(): Response
    {
        $notes = $this->pages->findBy(['type' => TypePage::News], ['majLe' => 'DESC']);
        $publiees = array_filter($notes, fn (Page $p) => $p->isPubliee());
        try {
            $catalogue = json_decode($this->catalogue->brut(), true);
            $modeles = 0;
            foreach ($catalogue['fournisseurs'] as $fournisseur) {
                foreach ($fournisseur['connexions'] ?? [] as $connexion) {
                    $modeles += count($connexion['modeles'] ?? []);
                }
            }
            $etatCatalogue = ['ok' => true, 'fournisseurs' => count($catalogue['fournisseurs']), 'modeles' => $modeles, 'genere' => $catalogue['genere'] ?? null];
        } catch (\Throwable) {
            $etatCatalogue = ['ok' => false];
        }

        return $this->render('admin/tableau.html.twig', [
            'wiki' => $this->pages->findOneBy(['type' => TypePage::Wiki, 'cle' => 'wiki']),
            'notes' => array_slice($notes, 0, 6),
            'nbPubliees' => count($publiees),
            'nbBrouillons' => count($notes) - count($publiees),
            'derniere' => $this->pages->versionsPubliees()[0] ?? null,
            'catalogue' => $etatCatalogue,
        ]);
    }

    /** Le wiki est une page unique : le menu mène droit à son édition (créée vide au besoin). */
    #[Route('/admin/wiki', name: 'admin_wiki')]
    public function wiki(EntityManagerInterface $em, AdminUrlGenerator $url): RedirectResponse
    {
        $wiki = $this->pages->findOneBy(['type' => TypePage::Wiki, 'cle' => 'wiki']);
        if ($wiki === null) {
            $wiki = (new Page())->setType(TypePage::Wiki)->setCle('wiki')->setTitre('Les fonctionnalités de 418');
            $em->persist($wiki);
            $em->flush();
        }

        return $this->redirect($url->setController(PageCrudController::class)
            ->setAction(Action::EDIT)->setEntityId($wiki->getId())->generateUrl());
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('<span class="marque-418">418</span><span class="marque-cloud">.cloud</span>')
            ->setFaviconPath('data:,')
            ->renderContentMaximized()
            ->setLocales(['fr']);
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Tableau de bord', 'fa fa-gauge');
        yield MenuItem::section('Contenu');
        yield MenuItem::linkToRoute('Wiki', 'fa fa-book', 'admin_wiki');
        yield MenuItem::linkToCrud('Patch notes', 'fa fa-list', Page::class);
        yield MenuItem::section('Site');
        yield MenuItem::linkToUrl('Voir le site', 'fa fa-arrow-up-right-from-square', '/')->setLinkTarget('_blank');
        yield MenuItem::linkToUrl('Catalogue OpenArchi', 'fa fa-code', '/api.json')->setLinkTarget('_blank');
        yield MenuItem::linkToLogout('Déconnexion', 'fa fa-right-from-bracket');
    }

    public function configureAssets(): Assets
    {
        return Assets::new()
            ->addCssFile('/assets/composants.css')
            ->addCssFile('/assets/admin.css')
            ->addJsFile('/assets/vendor/tinymce/tinymce.min.js')
            ->addJsFile('/assets/admin.js');
    }
}
