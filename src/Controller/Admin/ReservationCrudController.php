<?php
namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Enum\StatutReservation;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;

class ReservationCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Reservation::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('adherent');
        yield AssociationField::new('edition');
        yield AssociationField::new('siteRetrait');
        yield DateTimeField::new('dateDemande');
        yield ChoiceField::new('statut')->setChoices(StatutReservation::cases());
        yield DateTimeField::new('expireLe')->hideOnIndex();
    }
}