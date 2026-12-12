<?php

namespace App\Events;

class CommerceChanged
{
    public function __construct(public int $eventId) {}
}
