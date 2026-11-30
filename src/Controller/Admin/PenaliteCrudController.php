<?php
namespace App\Controller\Admin;

use App\Entity\Penalite;
use App\Enum\StatutPenalite;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class PenaliteCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Penalite::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('pret');
        yield AssociationField::new('adherent');
        yield TextField::new('montant');
        yield TextField::new('motif');
        yield ChoiceField::new('statut')->setChoices(StatutPenalite::cases());
    }
}