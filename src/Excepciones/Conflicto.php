<?php
namespace App\Excepciones;

final class Conflicto extends ErrorHttp
{
    public const CODIGO = 409;
}
