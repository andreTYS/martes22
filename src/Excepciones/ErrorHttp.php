<?php
namespace App\Excepciones;

use RuntimeException;

abstract class ErrorHttp extends RuntimeException
{
    public const CODIGO = 500;
}
