<?php

namespace Tests\Unit;

use App\Models\Lane;
use App\Models\Shipment;
use App\Services\EtaService;
use Carbon\Carbon;
use Tests\TestCase;

class EtaServiceTest extends TestCase
{
    private function shipmentWithArrival(string $expected, ?string $estimated = null, ?string $delivered = null, int $threshold = 12): Shipment
    {
        $shipment = new Shipment([
            'expected_arrival' => Carbon::parse($expected),
            'estimated_arrival' => $estimated ? Carbon::parse($estimated) : null,
            'delivered_at' => $delivered ? Carbon::parse($delivered) : null,
            'current_status' => $delivered ? 'DELIVERED' : 'IN_TRANSIT',
        ]);
        $shipment->setRelation('lane', new Lane(['delay_threshold_hours' => $threshold]));

        return $shipment;
    }

    public function test_on_time_shipment_has_no_delay(): void
    {
        $eta = (new EtaService())->forShipment($this->shipmentWithArrival('2026-03-10 08:00:00'));

        $this->assertSame(0.0, $eta['delay_hours']);
        $this->assertFalse($eta['is_delayed']);
        $this->assertTrue($eta['on_time']);
        $this->assertSame('NONE', $eta['severity']);
        $this->assertFalse($eta['breaches_lane_threshold']);
    }

    public function test_low_severity_up_to_six_hours(): void
    {
        $eta = (new EtaService())->forShipment($this->shipmentWithArrival(
            '2026-03-10 08:00:00',
            '2026-03-10 14:00:00'
        ));

        $this->assertSame(6.0, $eta['delay_hours']);
        $this->assertSame('LOW', $eta['severity']);
        $this->assertFalse($eta['breaches_lane_threshold']);
    }

    public function test_medium_severity_between_six_and_twenty_four_hours(): void
    {
        $eta = (new EtaService())->forShipment($this->shipmentWithArrival(
            '2026-03-10 08:00:00',
            '2026-03-11 08:00:00'
        ));

        $this->assertSame(24.0, $eta['delay_hours']);
        $this->assertSame('MEDIUM', $eta['severity']);
        $this->assertTrue($eta['breaches_lane_threshold']);
    }

    public function test_high_severity_above_twenty_four_hours(): void
    {
        $eta = (new EtaService())->forShipment($this->shipmentWithArrival(
            '2026-03-10 08:00:00',
            '2026-03-12 09:00:00'
        ));

        $this->assertSame(49.0, $eta['delay_hours']);
        $this->assertSame('HIGH', $eta['severity']);
        $this->assertTrue($eta['breaches_lane_threshold']);
        $this->assertStringContainsString('Lane threshold 12 h — breached', $eta['explanation']);
    }

    public function test_delivered_timestamp_takes_precedence(): void
    {
        $eta = (new EtaService())->forShipment($this->shipmentWithArrival(
            '2026-03-10 08:00:00',
            '2026-03-14 08:00:00',
            '2026-03-10 10:00:00'
        ));

        $this->assertSame('delivered_at', $eta['reference_source']);
        $this->assertSame(2.0, $eta['delay_hours']);
        $this->assertSame('LOW', $eta['severity']);
        $this->assertTrue($eta['delivered']);
    }

    public function test_lane_threshold_from_corridor_applies(): void
    {
        $eta = (new EtaService())->forShipment($this->shipmentWithArrival(
            '2026-03-10 08:00:00',
            '2026-03-10 23:00:00',
            null,
            24
        ));

        $this->assertSame(15.0, $eta['delay_hours']);
        $this->assertSame(24, $eta['lane_threshold_hours']);
        $this->assertFalse($eta['breaches_lane_threshold']);
    }
}
