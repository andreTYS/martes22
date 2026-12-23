<?php
namespace App\Dominio;

enum Estado: string
{
    case EnRevision = 'en_revision';
    case Devuelta = 'devuelta';
    case Programada = 'programada';
}
