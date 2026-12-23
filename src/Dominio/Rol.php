<?php
namespace App\Dominio;

enum Rol: string
{
    case Tecnico = 'tecnico';
    case Planificador = 'planificador';
    case Auditoria = 'auditoria';
}
