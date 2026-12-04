<?php

namespace App\Exceptions;

use RuntimeException;

/** Webhook dengan signature/token salah — ditolak 403 & dicatat (PRD §9, §12). */
class InvalidWebhookSignature extends RuntimeException {}
