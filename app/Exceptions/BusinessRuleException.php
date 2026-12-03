<?php

namespace App\Exceptions;

use Exception;

/**
 * A domain rule was violated (insufficient points, wrong family, ...).
 * Its message is written for end users and is safe to show; any other
 * exception is an unexpected failure and must not leak its message.
 */
class BusinessRuleException extends Exception {}
