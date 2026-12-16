<?php

namespace App\Controller\Admin;

use App\Entity\Page;
use App\Entity\TypePage;
use App\Repository\PageRepository;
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
    public function index(): Response
    {
        return $this->redirectToRoute('admin_wiki');
    }

    /** Le wiki est une page unique : le menu mène droit à son édition (créée vide au besoin). */
    #[Route('/admin/wiki', name: 'admin_wiki')]
    public function wiki(PageRepository $pages, EntityManagerInterface $em, AdminUrlGenerator $url): RedirectResponse
    {
        $wiki = $pages->findOneBy(['type' => TypePage::Wiki, 'cle' => 'wiki']);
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
        return Dashboard::new()->setTitle('418.cloud');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToRoute('Wiki', 'fa fa-book', 'admin_wiki');
        yield MenuItem::linkToCrud('Patch notes', 'fa fa-list', Page::class);
        yield MenuItem::linkToUrl('Voir le site', 'fa fa-arrow-up-right-from-square', '/')->setLinkTarget('_blank');
        yield MenuItem::linkToLogout('Déconnexion', 'fa fa-sign-out');
    }

    public function configureAssets(): Assets
    {
        return Assets::new()
            ->addJsFile('/assets/vendor/tinymce/tinymce.min.js')
            ->addJsFile('/assets/admin.js');
    }
}
