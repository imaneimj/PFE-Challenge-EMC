<?php

namespace App\Enum;

enum StatutExemplaire: string
{
case DISPONIBLE = 'disponible';
case EMPRUNTE = 'emprunte';
case RESERVE = 'reserve';
case EN_TRANSIT = 'en_transit';
case PERDU = 'perdu';
case RETIRE = 'retire';
}
