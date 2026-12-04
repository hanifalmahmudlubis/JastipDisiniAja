<?php

namespace App\Exceptions;

use App\Enums\OrderStatus;

class InvalidOrderTransition extends DomainRuleException
{
    public static function make(OrderStatus $from, OrderStatus $to): self
    {
        return new self("Status pesanan tidak bisa diubah dari \"{$from->label()}\" ke \"{$to->label()}\".");
    }
}
