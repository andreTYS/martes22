<?php
namespace App\Excepciones;

final class Prohibido extends ErrorHttp
{
    public const CODIGO = 403;
}
