<?php

namespace App\Services;

use RuntimeException;

/** Error "esperado" de una reserva: su mensaje es seguro para mostrarlo al usuario. */
class ReservaException extends RuntimeException
{
}
