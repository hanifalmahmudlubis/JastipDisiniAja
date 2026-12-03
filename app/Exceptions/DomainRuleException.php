<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Pelanggaran aturan bisnis yang pesannya aman & berguna untuk ditampilkan ke user
 * (Bahasa Indonesia). Dirender sebagai redirect back + flash `error` (lihat bootstrap/app.php).
 */
class DomainRuleException extends RuntimeException {}
