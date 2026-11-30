<?php

namespace App\Services;

use App\Models\Shipment;
use Carbon\CarbonInterface;

class EtaService
{
    /**
     * Deterministic ETA/delay rule (brief, slide 08).
     *
     * delay = (delivered_at | estimated_arrival | expected_arrival) - expected_arrival
     * severity bands: 0-6h LOW, >6-24h MEDIUM, >24h HIGH
     * the lane threshold (12/18/24h) marks a shipment as breaching its corridor SLA.
     */
    public function forShipment(Shipment $shipment): array
    {
        $threshold = $shipment->lane?->delay_threshold_hours ?? 18;
        $expected = $shipment->expected_arrival;
        $estimated = $shipment->estimated_arrival;
        $delivered = $shipment->delivered_at;

        $reference = $delivered ?? $estimated ?? $expected;
        $referenceSource = $delivered ? 'delivered_at' : ($estimated ? 'estimated_arrival' : 'expected_arrival');

        $delayHours = 0.0;
        if ($expected && $reference) {
            $delayHours = round($expected->diffInMinutes($reference, false) / 60, 1);
        }

        $delayHours = (float) $delayHours;
        $isDelayed = $delayHours > 0.0;
        $severity = $this->severity($delayHours);
        $breachesThreshold = $isDelayed && $delayHours > $threshold;

        return [
            'expected_at' => $expected?->toIso8601String(),
            'estimated_at' => $estimated?->toIso8601String(),
            'delivered_at' => $delivered?->toIso8601String(),
            'reference_source' => $referenceSource,
            'delay_hours' => $delayHours,
            'is_delayed' => $isDelayed,
            'on_time' => ! $isDelayed,
            'severity' => $severity,
            'lane_threshold_hours' => $threshold,
            'breaches_lane_threshold' => $breachesThreshold,
            'delivered' => $shipment->current_status === 'DELIVERED',
            'explanation' => $this->explain($shipment, $delayHours, $threshold, $severity, $referenceSource),
        ];
    }

    public function severity(float $delayHours): string
    {
        if ($delayHours <= 0) {
            return 'NONE';
        }
        if ($delayHours <= 6) {
            return 'LOW';
        }
        if ($delayHours <= 24) {
            return 'MEDIUM';
        }

        return 'HIGH';
    }

    protected function explain(Shipment $shipment, float $delayHours, int $threshold, string $severity, string $source): string
    {
        $expected = $shipment->expected_arrival?->format('d M Y H:i') ?? 'n/a';
        $reference = match ($source) {
            'delivered_at' => $shipment->delivered_at?->format('d M Y H:i'),
            'estimated_arrival' => $shipment->estimated_arrival?->format('d M Y H:i'),
            default => $shipment->expected_arrival?->format('d M Y H:i'),
        } ?? 'n/a';

        if ($delayHours <= 0) {
            $early = abs($delayHours);
            return sprintf(
                'On schedule. %s %s is %s h ahead of the expected arrival %s. Lane SLA threshold is %d h.',
                str_replace('_', ' ', $source),
                $reference,
                $early > 0 ? $this->fmt($early) : '0',
                $expected,
                $threshold
            );
        }

        return sprintf(
            'Delayed by %s h: %s %s vs expected arrival %s. Severity %s (0-6h LOW, >6-24h MEDIUM, >24h HIGH). Lane threshold %d h %s.',
            $this->fmt($delayHours),
            str_replace('_', ' ', $source),
            $reference,
            $expected,
            $severity,
            $threshold,
            $delayHours > $threshold ? '— breached' : '— within tolerance'
        );
    }

    protected function fmt(float $hours): string
    {
        return rtrim(rtrim(number_format($hours, 1, '.', ''), '0'), '.');
    }

    public function hoursBetween(?CarbonInterface $a, ?CarbonInterface $b): ?float
    {
        if (! $a || ! $b) {
            return null;
        }

        return round($a->diffInMinutes($b) / 60, 1);
    }
}
