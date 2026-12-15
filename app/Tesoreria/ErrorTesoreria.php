<?php

namespace App\Tesoreria;

use RuntimeException;

/**
 * Regla de negocio de Tesorería no cumplida. El mensaje se muestra al usuario.
 */
class ErrorTesoreria extends RuntimeException {}
