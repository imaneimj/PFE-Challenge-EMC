<?php

namespace App\Enum;

enum StatutReservation: string
{
case EN_ATTENTE = 'en_attente';
case DISPONIBLE = 'disponible';
case SATISFAITE = 'satisfaite';
case EXPIREE = 'expiree';
case ANNULEE = 'annulee';
}
