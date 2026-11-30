<?php
namespace App\Controller\Admin;

use App\Entity\Transfert;
use App\Enum\StatutTransfert;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;

class TransfertCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Transfert::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield AssociationField::new('exemplaire');
        yield AssociationField::new('origine');
        yield AssociationField::new('destination');
        yield DateTimeField::new('dateEnvoi');
        yield DateTimeField::new('dateReception')->hideOnIndex();
        yield ChoiceField::new('statut')->setChoices(StatutTransfert::cases());
    }
}