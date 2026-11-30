<?php

namespace Tests\Unit;

use App\Support\Domain;
use PHPUnit\Framework\TestCase;

class DomainTest extends TestCase
{
    public function test_lifecycle_allows_only_forward_transitions(): void
    {
        $this->assertTrue(Domain::canTransition('CREATED', 'BOOKED'));
        $this->assertFalse(Domain::canTransition('CREATED', 'IN_TRANSIT'));
        $this->assertTrue(Domain::canTransition('IN_TRANSIT', 'DELIVERED'));
    }

    public function test_delivered_is_terminal(): void
    {
        $this->assertSame([], Domain::nextStatuses('DELIVERED'));

        foreach (Domain::STATUSES as $status) {
            $this->assertFalse(Domain::canTransition('DELIVERED', $status));
        }
    }

    public function test_unknown_status_has_no_transitions(): void
    {
        $this->assertSame([], Domain::nextStatuses('LOST'));
        $this->assertFalse(Domain::canTransition('LOST', 'BOOKED'));
    }
}
