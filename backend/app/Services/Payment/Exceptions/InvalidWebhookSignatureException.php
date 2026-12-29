<?php

namespace App\Services\Payment\Exceptions;

use RuntimeException;

class InvalidWebhookSignatureException extends RuntimeException {}
