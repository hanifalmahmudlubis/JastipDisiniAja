<?php

namespace App\Exceptions;

/**
 * Driver API dipilih tapi key/kelasnya belum siap (PRD §5.13) — salah konfigurasi langsung ketahuan.
 */
class IntegrationNotConfiguredException extends DomainRuleException {}
