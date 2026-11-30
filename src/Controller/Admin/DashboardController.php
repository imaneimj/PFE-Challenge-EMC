<?php
namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return $this->render('@EasyAdmin/page/content.html.twig');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Médiathèques — Back-office');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Accueil', 'fa fa-home');
        yield MenuItem::linkToRoute('Poste de prêt', 'fa fa-desktop', 'app_biblio');
        yield MenuItem::linkToRoute('Statistiques', 'fa fa-chart-bar', 'app_stats');
        yield MenuItem::linkToRoute('Import ISBN', 'fa fa-cloud-arrow-down', 'app_import');
        yield MenuItem::linkToRoute('Site public', 'fa fa-globe', 'app_catalogue');
        yield MenuItem::section('Catalogue');
        yield MenuItem::linkTo(OeuvreCrudController::class, 'Œuvres', 'fa fa-book');
        yield MenuItem::linkTo(EditionCrudController::class, 'Éditions', 'fa fa-bookmark');
        yield MenuItem::linkTo(ExemplaireCrudController::class, 'Exemplaires', 'fa fa-barcode');
        yield MenuItem::linkTo(PersonneCrudController::class, 'Personnes', 'fa fa-user-pen');
        yield MenuItem::linkTo(ContributionCrudController::class, 'Contributions', 'fa fa-people-group');
        yield MenuItem::section('Adhérents');
        yield MenuItem::linkTo(AdherentCrudController::class, 'Adhérents', 'fa fa-users');
        yield MenuItem::linkTo(FormuleCrudController::class, 'Formules', 'fa fa-id-card');
        yield MenuItem::section('Circulation');
        yield MenuItem::linkTo(PretCrudController::class, 'Prêts', 'fa fa-right-left');
        yield MenuItem::linkTo(ReservationCrudController::class, 'Réservations', 'fa fa-hourglass');
        yield MenuItem::linkTo(PenaliteCrudController::class, 'Pénalités', 'fa fa-coins');
        yield MenuItem::linkTo(TransfertCrudController::class, 'Transferts', 'fa fa-truck');
        yield MenuItem::section('Réseau');
        yield MenuItem::linkTo(SiteCrudController::class, 'Sites', 'fa fa-building');
        yield MenuItem::section('Administration')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(UtilisateurCrudController::class, 'Comptes utilisateurs', 'fa fa-user-shield')->setPermission('ROLE_ADMIN');
        yield MenuItem::linkTo(JournalAuditCrudController::class, 'Journal d\'audit', 'fa fa-clipboard-list')->setPermission('ROLE_ADMIN');
    }
}