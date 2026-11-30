<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Lane;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\AppNotification;
use App\Models\User;
use App\Support\Domain;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DemoSeeder extends Seeder
{
    private array $locations = [];
    private array $lanes = [];
    private array $carriers = [];
    private array $customers = [];
    private array $staff = [];
    private array $auditBuffer = [];
    private array $notificationBuffer = [];

    public function run(): void
    {
        mt_srand(20261130);
        Carbon::setTestNow(Carbon::now()->startOfHour());

        $this->seedUsers();
        $this->seedLanes();
        $this->seedCarriers();
        $this->seedLocations();
        $this->seedShipments();
        $this->flushAudit();
        $this->flushNotifications();

        Carbon::setTestNow();
    }

    private function seedUsers(): void
    {
        $password = env('CARGOTRACE_DEMO_PASSWORD', 'CargoTrace#2026');

        $this->staff = [
            User::create([
                'name' => 'Ayu Prameswari',
                'email' => 'admin@cargotrace.test',
                'password' => $password,
                'role' => 'admin',
                'company' => 'CargoTrace Operations',
                'phone' => '+62 811 9000 101',
                'email_verified_at' => now(),
            ]),
            User::create([
                'name' => 'Bima Saputra',
                'email' => 'operator@cargotrace.test',
                'password' => $password,
                'role' => 'operator',
                'company' => 'CargoTrace Operations',
                'phone' => '+62 811 9000 102',
                'email_verified_at' => now(),
            ]),
            User::create([
                'name' => 'Clara Wijaya',
                'email' => 'clara.operator@cargotrace.test',
                'password' => $password,
                'role' => 'operator',
                'company' => 'CargoTrace Operations',
                'phone' => '+62 811 9000 103',
                'email_verified_at' => now(),
            ]),
        ];

        $this->customers = [
            User::create([
                'name' => 'Dewi Kartika',
                'email' => 'customer@cargotrace.test',
                'password' => $password,
                'role' => 'customer',
                'company' => 'Nusantara Foods',
                'phone' => '+62 812 3456 7801',
                'email_verified_at' => now(),
            ]),
            User::create([
                'name' => 'Marcus Reed',
                'email' => 'atlas@cargotrace.test',
                'password' => $password,
                'role' => 'customer',
                'company' => 'Atlas Retail Group',
                'phone' => '+1 213 555 0142',
                'email_verified_at' => now(),
            ]),
            User::create([
                'name' => 'Olivia Chen',
                'email' => 'southern@cargotrace.test',
                'password' => $password,
                'role' => 'customer',
                'company' => 'Southern Cross Imports',
                'phone' => '+61 2 5550 8821',
                'email_verified_at' => now(),
            ]),
            User::create([
                'name' => 'Rafael Tan',
                'email' => 'meridian@cargotrace.test',
                'password' => $password,
                'role' => 'customer',
                'company' => 'Meridian Electronics',
                'phone' => '+65 6555 0199',
                'email_verified_at' => now(),
            ]),
        ];
    }

    private function seedLanes(): void
    {
        $this->lanes = [
            'EU' => Lane::create([
                'code' => 'EU',
                'name' => 'Southeast Asia → Europe',
                'origin_region' => 'Southeast Asia',
                'destination_region' => 'Europe',
                'delay_threshold_hours' => 12,
                'kpi' => 'on_time_rate',
                'focus_exception' => 'CUSTOMS_HOLD',
                'description' => 'High-volume Asia-Europe corridor. SLA breach is measured against a 12 hour threshold; on-time delivery rate is the primary KPI.',
            ]),
            'NA' => Lane::create([
                'code' => 'NA',
                'name' => 'Asia → North America',
                'origin_region' => 'Asia',
                'destination_region' => 'North America',
                'delay_threshold_hours' => 18,
                'kpi' => 'avg_delay',
                'focus_exception' => 'WEATHER_DELAY',
                'description' => 'Trans-Pacific corridor exposed to winter storms. Average delay duration is tracked against an 18 hour threshold.',
            ]),
            'AU' => Lane::create([
                'code' => 'AU',
                'name' => 'Southeast Asia → Australia',
                'origin_region' => 'Southeast Asia',
                'destination_region' => 'Australia',
                'delay_threshold_hours' => 24,
                'kpi' => 'resolution_time',
                'focus_exception' => 'DOCUMENTATION_ISSUE',
                'description' => 'Southern corridor with strict biosecurity documents. Exception resolution time is the KPI, threshold 24 hours.',
            ]),
        ];
    }

    private function seedCarriers(): void
    {
        $rows = [
            ['Maersk Line', 'MAEU', 'OCEAN', 'ops@maersk.example'],
            ['CMA CGM', 'CMDU', 'OCEAN', 'ops@cmacgm.example'],
            ['Hapag-Lloyd', 'HLCU', 'OCEAN', 'ops@hapag.example'],
            ['Ocean Network Express', 'ONEY', 'OCEAN', 'ops@one.example'],
            ['Evergreen Marine', 'EGLV', 'OCEAN', 'ops@evergreen.example'],
            ['Singapore Airlines Cargo', 'SQC', 'AIR', 'cargo@sq.example'],
            ['DHL Express', 'DHLX', 'COURIER', 'ops@dhl.example'],
        ];

        foreach ($rows as [$name, $code, $mode, $email]) {
            $this->carriers[$code] = Carrier::create([
                'name' => $name,
                'code' => $code,
                'mode' => $mode,
                'contact_email' => $email,
                'is_active' => true,
            ]);
        }
    }

    private function seedLocations(): void
    {
        $rows = [
            ['SGSIN', 'Port of Singapore', 'Singapore', 'Southeast Asia', 'PORT', 1.264, 103.840, 'Asia/Singapore'],
            ['IDTPP', 'Tanjung Priok', 'Indonesia', 'Southeast Asia', 'PORT', -6.104, 106.886, 'Asia/Jakarta'],
            ['MYPKG', 'Port Klang', 'Malaysia', 'Southeast Asia', 'PORT', 3.004, 101.392, 'Asia/Kuala_Lumpur'],
            ['THLCH', 'Laem Chabang', 'Thailand', 'Southeast Asia', 'PORT', 13.082, 100.885, 'Asia/Bangkok'],
            ['VNSGN', 'Cat Lai (Ho Chi Minh)', 'Vietnam', 'Southeast Asia', 'PORT', 10.762, 106.700, 'Asia/Ho_Chi_Minh'],
            ['HKHKG', 'Hong Kong International', 'Hong Kong', 'Asia', 'AIRPORT', 22.308, 113.918, 'Asia/Hong_Kong'],
            ['CNSHA', 'Port of Shanghai', 'China', 'Asia', 'PORT', 30.620, 122.060, 'Asia/Shanghai'],
            ['CNNGB', 'Port of Ningbo', 'China', 'Asia', 'PORT', 29.870, 121.550, 'Asia/Shanghai'],
            ['KRPUS', 'Port of Busan', 'South Korea', 'Asia', 'PORT', 35.100, 129.040, 'Asia/Seoul'],
            ['JPTYO', 'Port of Tokyo', 'Japan', 'Asia', 'PORT', 35.620, 139.790, 'Asia/Tokyo'],
            ['NLRTM', 'Port of Rotterdam', 'Netherlands', 'Europe', 'PORT', 51.950, 4.140, 'Europe/Amsterdam'],
            ['DEHAM', 'Port of Hamburg', 'Germany', 'Europe', 'PORT', 53.550, 9.990, 'Europe/Berlin'],
            ['BEANR', 'Port of Antwerp', 'Belgium', 'Europe', 'PORT', 51.260, 4.400, 'Europe/Brussels'],
            ['GBFXT', 'Port of Felixstowe', 'United Kingdom', 'Europe', 'PORT', 51.960, 1.350, 'Europe/London'],
            ['USLAX', 'Port of Los Angeles', 'United States', 'North America', 'PORT', 33.740, -118.270, 'America/Los_Angeles'],
            ['USLGB', 'Port of Long Beach', 'United States', 'North America', 'PORT', 33.750, -118.190, 'America/Los_Angeles'],
            ['USNYC', 'Port of New York', 'United States', 'North America', 'PORT', 40.670, -74.050, 'America/New_York'],
            ['USSAV', 'Port of Savannah', 'United States', 'North America', 'PORT', 32.080, -81.090, 'America/New_York'],
            ['CAVAN', 'Port of Vancouver', 'Canada', 'North America', 'PORT', 49.290, -123.110, 'America/Vancouver'],
            ['AUSYD', 'Port of Sydney', 'Australia', 'Australia', 'PORT', -33.870, 151.210, 'Australia/Sydney'],
            ['AUMEL', 'Port of Melbourne', 'Australia', 'Australia', 'PORT', -37.840, 144.920, 'Australia/Melbourne'],
            ['AUBNE', 'Port of Brisbane', 'Australia', 'Australia', 'PORT', -27.380, 153.160, 'Australia/Brisbane'],
            ['AUFRE', 'Port of Fremantle', 'Australia', 'Australia', 'PORT', -32.060, 115.750, 'Australia/Perth'],
            ['NZAKL', 'Port of Auckland', 'New Zealand', 'Australia', 'PORT', -36.840, 174.770, 'Pacific/Auckland'],
        ];

        foreach ($rows as [$code, $name, $country, $region, $type, $lat, $lng, $tz]) {
            $this->locations[$code] = Location::create([
                'code' => $code,
                'name' => $name,
                'country' => $country,
                'region' => $region,
                'type' => $type,
                'latitude' => $lat,
                'longitude' => $lng,
                'timezone' => $tz,
                'is_active' => true,
            ]);
        }
    }

    private function seedShipments(): void
    {
        $plans = [
            'EU' => [
                'transit' => 14,
                'routes' => [['SGSIN', 'NLRTM'], ['IDTPP', 'DEHAM'], ['MYPKG', 'BEANR'], ['THLCH', 'NLRTM'], ['VNSGN', 'GBFXT'], ['SGSIN', 'BEANR']],
                'carriers' => ['MAEU', 'CMDU', 'HLCU', 'ONEY', 'EGLV', 'MAEU'],
                'rows' => [
                    ['DELIVERED', -16, -3, 'Electronics'],
                    ['DELIVERED', -12, 15, 'Textiles'],
                    ['DELIVERED', -8, 1, 'Machinery'],
                    ['IN_TRANSIT', 3, 19, 'Electronics'],
                    ['IN_TRANSIT', 5, 0, 'Frozen Food'],
                    ['PICKED_UP', 9, 7, 'Consumer Goods'],
                    ['BOOKED', 17, 0, 'Automotive Parts'],
                    ['DELIVERED', -5, -9, 'Medical Supplies'],
                    ['IN_TRANSIT', 2, 14, 'Consumer Goods'],
                    ['CREATED', 16, 0, 'Chemicals'],
                    ['PICKED_UP', 8, 0, 'Textiles'],
                    ['IN_TRANSIT', 6, -2, 'Machinery'],
                ],
            ],
            'NA' => [
                'transit' => 17,
                'routes' => [['CNSHA', 'USLAX'], ['CNNGB', 'USLGB'], ['KRPUS', 'USNYC'], ['JPTYO', 'USSAV'], ['HKHKG', 'CAVAN'], ['SGSIN', 'USLAX']],
                'carriers' => ['ONEY', 'CMDU', 'MAEU', 'HLCU', 'SQC', 'EGLV'],
                'rows' => [
                    ['DELIVERED', -15, -5, 'Automotive Parts'],
                    ['DELIVERED', -9, 27, 'Electronics'],
                    ['DELIVERED', -4, 2, 'Consumer Goods'],
                    ['IN_TRANSIT', 4, 26, 'Machinery'],
                    ['IN_TRANSIT', 7, 0, 'Textiles'],
                    ['PICKED_UP', 11, 4, 'Frozen Food'],
                    ['BOOKED', 20, 0, 'Electronics'],
                    ['DELIVERED', -7, -11, 'Medical Supplies'],
                    ['IN_TRANSIT', 3, 21, 'Chemicals'],
                    ['CREATED', 19, 0, 'Consumer Goods'],
                    ['PICKED_UP', 10, 0, 'Automotive Parts'],
                    ['IN_TRANSIT', 5, 9, 'Textiles'],
                ],
            ],
            'AU' => [
                'transit' => 9,
                'routes' => [['SGSIN', 'AUSYD'], ['IDTPP', 'AUMEL'], ['MYPKG', 'AUBNE'], ['VNSGN', 'AUFRE'], ['SGSIN', 'NZAKL'], ['THLCH', 'AUSYD']],
                'carriers' => ['EGLV', 'ONEY', 'CMDU', 'MAEU', 'HLCU', 'CMDU'],
                'rows' => [
                    ['DELIVERED', -11, -2, 'Frozen Food'],
                    ['DELIVERED', -6, 32, 'Consumer Goods'],
                    ['DELIVERED', -3, 0, 'Textiles'],
                    ['IN_TRANSIT', 2, 30, 'Machinery'],
                    ['IN_TRANSIT', 4, 0, 'Medical Supplies'],
                    ['PICKED_UP', 6, 6, 'Chemicals'],
                    ['BOOKED', 12, 0, 'Electronics'],
                    ['DELIVERED', -8, -7, 'Frozen Food'],
                    ['IN_TRANSIT', 1, 12, 'Consumer Goods'],
                    ['CREATED', 11, 0, 'Automotive Parts'],
                    ['PICKED_UP', 5, 0, 'Textiles'],
                    ['IN_TRANSIT', 3, 26, 'Electronics'],
                ],
            ],
        ];

        $exceptionPlan = [
            'EU' => [
                0 => ['CUSTOMS_HOLD', 'MEDIUM', 'RESOLVED', 'Customs requested an additional certificate of origin at Rotterdam.'],
                3 => ['CUSTOMS_HOLD', 'HIGH', 'OPEN', 'EU customs hold due to HS code mismatch on declared electronics.'],
                5 => ['DAMAGED', 'LOW', 'OPEN', 'Carton damage reported during container stuffing inspection.'],
                8 => ['PORT_CONGESTION', 'MEDIUM', 'INVESTIGATING', 'Berth waiting time at Antwerp exceeded 30 hours.'],
            ],
            'NA' => [
                1 => ['PORT_CONGESTION', 'LOW', 'RESOLVED', 'Long Beach terminal backlog delayed discharge operations.'],
                3 => ['WEATHER_DELAY', 'HIGH', 'OPEN', 'North Pacific storm system forced a 26 hour routing deviation.'],
                5 => ['WEATHER_DELAY', 'LOW', 'RESOLVED', 'Heavy fog suspended vanning at Busan feeder terminal.'],
                11 => ['MISROUTED', 'MEDIUM', 'OPEN', 'Container was discharged at the wrong terminal in Savannah.'],
            ],
            'AU' => [
                3 => ['DOCUMENTATION_ISSUE', 'HIGH', 'OPEN', 'Biosecurity declaration is incomplete; cargo held at Fremantle.'],
                8 => ['DAMAGED', 'MEDIUM', 'INVESTIGATING', 'Water ingress detected in bay 12 of the container.'],
                9 => ['DOCUMENTATION_ISSUE', 'MEDIUM', 'RESOLVED', 'Packing list mismatch corrected and re-submitted to customs.'],
            ],
        ];

        $referenceSeq = 2401;

        foreach ($plans as $laneCode => $plan) {
            $lane = $this->lanes[$laneCode];

            foreach ($plan['rows'] as $index => [$status, $etaDays, $delayHours, $cargo]) {
                $route = $plan['routes'][$index % count($plan['routes'])];
                $origin = $this->locations[$route[0]];
                $destination = $this->locations[$route[1]];
                $carrierCode = $plan['carriers'][$index % count($plan['carriers'])];
                $carrier = $this->carriers[$carrierCode];
                $customer = $this->customers[$index % count($this->customers)];

                $expectedArrival = now()->copy()->addDays($etaDays)->setTime(8 + ($index % 8), 0);
                $departure = $expectedArrival->copy()->subDays($plan['transit']);
                $leadDays = in_array($status, ['CREATED', 'BOOKED'], true) ? 4 : 2;
                $createdAt = $departure->copy()->subDays($leadDays)->subHours(3);
                $estimated = in_array($status, ['PICKED_UP', 'IN_TRANSIT'], true)
                    ? $expectedArrival->copy()->addHours($delayHours)
                    : null;
                $deliveredAt = $status === 'DELIVERED' ? $expectedArrival->copy()->addHours($delayHours) : null;

                $weight = 1200 + ($index * 137) % 9000;
                $volume = round(4 + ($index * 1.7) % 36, 2);

                $shipment = new Shipment([
                    'shipment_number' => 'CT-' . now()->format('y') . str_pad((string) (1000 + $referenceSeq), 5, '0', STR_PAD_LEFT),
                    'reference_number' => 'REF-' . $laneCode . '-' . $referenceSeq,
                    'customer_id' => $customer->id,
                    'carrier_id' => $carrier->id,
                    'lane_id' => $lane->id,
                    'origin_location_id' => $origin->id,
                    'destination_location_id' => $destination->id,
                    'cargo_type' => $cargo,
                    'weight_kg' => $weight,
                    'volume_m3' => $volume,
                    'expected_departure' => $departure,
                    'expected_arrival' => $expectedArrival,
                    'estimated_arrival' => $estimated,
                    'actual_departure' => in_array($status, ['IN_TRANSIT', 'DELIVERED'], true) ? $departure : null,
                    'delivered_at' => $deliveredAt,
                    'current_status' => $status,
                    'notes' => 'Booked on the ' . $lane->name . ' corridor. Customer reference REF-' . $laneCode . '-' . $referenceSeq . '.',
                    'created_by' => $this->staff[$index % count($this->staff)]->id,
                ]);
                $shipment->created_at = $createdAt;
                $shipment->updated_at = $deliveredAt ?? min(now(), $estimated ?? now());
                $shipment->save();
                $referenceSeq++;

                $this->seedItems($shipment, $cargo, $index);
                $timeline = $this->seedTimeline($shipment, $status, $createdAt, $departure, $deliveredAt, $estimated, $origin, $destination, $index);
                $this->seedExceptionsFor($shipment, $exceptionPlan[$laneCode][$index] ?? null, $lane, $timeline, $origin, $index);
                $this->bufferAuditCreation($shipment, $createdAt);

                if (in_array($status, ['PICKED_UP', 'IN_TRANSIT', 'DELIVERED'], true)) {
                    $this->notifyCustomer($shipment, 'tracking', 'Tracking update for ' . $shipment->shipment_number, sprintf(
                        'Shipment is %s. Latest checkpoint at %s.',
                        Domain::statusLabel($status),
                        $origin->name
                    ), $timeline['last_at'], $index % 3 === 0);
                }

                if ($deliveredAt) {
                    $this->notifyCustomer($shipment, 'status', $shipment->shipment_number . ' delivered', sprintf(
                        'Delivered at %s on %s.',
                        $destination->name,
                        $deliveredAt->format('d M Y H:i')
                    ), $deliveredAt, false);
                }
            }
        }
    }

    private function seedItems(Shipment $shipment, string $cargo, int $index): void
    {
        $catalog = [
            'Electronics' => [['Consumer electronics cartons', '8471.30'], ['Circuit board modules', '8534.00']],
            'Frozen Food' => [['Frozen seafood cartons (reefer)', '0306.17'], ['Frozen fruit pulp drums', '2007.99']],
            'Textiles' => [['Cotton apparel bales', '6109.10'], ['Synthetic fabric rolls', '5407.61']],
            'Automotive Parts' => [['Brake assembly crates', '8708.30'], ['Engine components (non-hazard)', '8407.34']],
            'Medical Supplies' => [['Sterile consumables', '9018.90'], ['Diagnostic reagent kits', '3822.00']],
            'Machinery' => [['Industrial pump units', '8413.70'], ['CNC spare parts', '8466.93']],
            'Consumer Goods' => [['Household appliance cartons', '8509.40'], ['Furniture flat packs', '9403.60']],
            'Chemicals' => [['Industrial resin drums (non-DG)', '3907.61'], ['Lubricant additive pails', '3811.21']],
        ];

        $lines = $catalog[$cargo] ?? [['General cargo cartons', '9999.99']];
        $count = 1 + ($index % 2);

        for ($i = 0; $i < $count; $i++) {
            [$description, $hs] = $lines[$i % count($lines)];
            ShipmentItem::create([
                'shipment_id' => $shipment->id,
                'description' => $description,
                'quantity' => 40 + (($index * 17 + $i * 23) % 260),
                'weight_kg' => round($shipment->weight_kg / $count, 2),
                'volume_m3' => round($shipment->volume_m3 / $count, 3),
                'hs_code' => $hs,
            ]);
        }
    }

    private function seedTimeline(
        Shipment $shipment,
        string $status,
        Carbon $createdAt,
        Carbon $departure,
        ?Carbon $deliveredAt,
        ?Carbon $estimated,
        Location $origin,
        Location $destination,
        int $index
    ): array {
        $events = [];
        $events[] = [
            'status' => 'CREATED',
            'type' => 'CHECKPOINT',
            'at' => $createdAt,
            'location' => $origin,
            'description' => 'Shipment registered at ' . $origin->name . ' and awaiting carrier booking.',
        ];

        $advance = in_array($status, ['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'], true);
        if ($advance) {
            $events[] = [
                'status' => 'BOOKED',
                'type' => 'CHECKPOINT',
                'at' => $createdAt->copy()->addHours(5),
                'location' => $origin,
                'description' => 'Space confirmed with carrier; booking accepted.',
            ];
        }

        if (in_array($status, ['PICKED_UP', 'IN_TRANSIT', 'DELIVERED'], true)) {
            $events[] = [
                'status' => 'PICKED_UP',
                'type' => 'PICKUP',
                'at' => $departure->copy()->subHours(8),
                'location' => $origin,
                'description' => 'Container picked up from shipper and gated in at ' . $origin->name . '.',
            ];
        }

        if (in_array($status, ['IN_TRANSIT', 'DELIVERED'], true)) {
            $events[] = [
                'status' => 'IN_TRANSIT',
                'type' => 'DEPARTURE',
                'at' => $departure,
                'location' => $origin,
                'description' => 'Vessel departed ' . $origin->name . ' bound for ' . $destination->name . '.',
            ];

            $end = $deliveredAt ? $deliveredAt->copy()->subHours(10) : min(now(), $estimated ?? now());
            $checkpoints = [
                [0.28, 'Ocean leg checkpoint reported by carrier AIS feed.'],
                [0.55, 'Vessel on schedule; no routing deviations reported.'],
                [0.78, 'Approaching destination region; berth window requested.'],
            ];

            foreach ($checkpoints as $ci => [$fraction, $text]) {
                $at = $departure->copy()->addMinutes((int) round($departure->diffInMinutes($end) * $fraction));
                if ($at->greaterThan($end) || $at->greaterThan(now())) {
                    continue;
                }
                $lat = $origin->latitude + ($destination->latitude - $origin->latitude) * $fraction;
                $lng = $origin->longitude + ($destination->longitude - $origin->longitude) * $fraction;
                $events[] = [
                    'status' => 'IN_TRANSIT',
                    'type' => 'CHECKPOINT',
                    'at' => $at,
                    'location' => null,
                    'latitude' => round($lat, 5),
                    'longitude' => round($lng, 5),
                    'description' => $text,
                ];
            }
        }

        if ($deliveredAt) {
            $events[] = [
                'status' => 'DELIVERED',
                'type' => 'DELIVERY',
                'at' => $deliveredAt,
                'location' => $destination,
                'description' => 'Cargo discharged and delivered at ' . $destination->name . '.',
            ];
        }

        $lastAt = $createdAt;
        foreach ($events as $event) {
            if ($event['at']->greaterThan(now()->addMinutes(10))) {
                continue;
            }
            if ($event['at']->lessThan($lastAt)) {
                continue;
            }
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'status' => $event['status'],
                'event_type' => $event['type'],
                'occurred_at' => $event['at'],
                'location_id' => $event['location']?->id ?? null,
                'latitude' => $event['latitude'] ?? $event['location']?->latitude,
                'longitude' => $event['longitude'] ?? $event['location']?->longitude,
                'description' => $event['description'],
                'is_exception' => false,
                'created_by' => $shipment->created_by,
            ]);
            $lastAt = $event['at'];
        }

        return ['last_at' => $lastAt];
    }

    private function seedExceptionsFor(Shipment $shipment, ?array $definition, Lane $lane, array $timeline, Location $origin, int $index): void
    {
        if (! $definition) {
            return;
        }

        [$type, $severity, $status, $description] = $definition;

        $detectedAt = $timeline['last_at']->copy()->addMinutes(35);
        if ($detectedAt->greaterThan(now())) {
            $detectedAt = now()->copy()->subHours(2);
        }
        if ($shipment->delivered_at && $detectedAt->greaterThan($shipment->delivered_at)) {
            $detectedAt = $shipment->delivered_at->copy()->subHours(14);
        }

        $resolvedAt = null;
        if ($status === 'RESOLVED') {
            $resolvedAt = $detectedAt->copy()->addHours(6 + ($index % 5) * 4);
            if ($resolvedAt->greaterThan(now())) {
                $resolvedAt = now()->copy()->subHour();
            }
            if ($shipment->delivered_at && $resolvedAt->greaterThan($shipment->delivered_at)) {
                $resolvedAt = $shipment->delivered_at->copy()->subHours(2);
            }
            if ($resolvedAt->lessThanOrEqualTo($detectedAt)) {
                $resolvedAt = $detectedAt->copy()->addHours(3);
            }
        }

        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'type' => $type,
            'severity' => $severity,
            'status' => $status,
            'detected_at' => $detectedAt,
            'resolved_at' => $resolvedAt,
            'description' => $description,
            'resolution_notes' => $resolvedAt ? 'Carrier documentation corrected, cargo released after inspection.' : null,
            'created_by' => $this->staff[($index + 1) % count($this->staff)]->id,
            'resolved_by' => $resolvedAt ? $this->staff[($index + 2) % count($this->staff)]->id : null,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => $shipment->current_status === 'DELIVERED' ? 'IN_TRANSIT' : $shipment->current_status,
            'event_type' => 'EXCEPTION',
            'occurred_at' => $detectedAt,
            'location_id' => $origin->id,
            'latitude' => $origin->latitude,
            'longitude' => $origin->longitude,
            'description' => Domain::exceptionTypeLabel($type) . ': ' . $description,
            'is_exception' => true,
            'created_by' => $exception->created_by,
        ]);

        $this->bufferAudit([
            'user_id' => $exception->created_by,
            'action' => 'exception.created',
            'entity_type' => 'exception',
            'entity_id' => $exception->id,
            'meta' => json_encode(['shipment_number' => $shipment->shipment_number, 'type' => $type, 'severity' => $severity]),
            'ip_address' => '127.0.0.1',
            'created_at' => $detectedAt,
            'updated_at' => $detectedAt,
        ]);

        if ($resolvedAt) {
            $this->bufferAudit([
                'user_id' => $exception->resolved_by,
                'action' => 'exception.resolved',
                'entity_type' => 'exception',
                'entity_id' => $exception->id,
                'meta' => json_encode(['shipment_number' => $shipment->shipment_number]),
                'ip_address' => '127.0.0.1',
                'created_at' => $resolvedAt,
                'updated_at' => $resolvedAt,
            ]);
        }

        $this->notifyCustomer(
            $shipment,
            'exception',
            Domain::exceptionTypeLabel($type) . ' on ' . $shipment->shipment_number,
            $description,
            $detectedAt,
            $status !== 'RESOLVED'
        );

        if ($resolvedAt) {
            $this->notifyCustomer(
                $shipment,
                'exception',
                'Exception resolved on ' . $shipment->shipment_number,
                Domain::exceptionTypeLabel($type) . ' has been resolved. Cargo released for onward movement.',
                $resolvedAt->copy()->addHours(1),
                false
            );
        }

        if ($severity === 'HIGH' && $status === 'OPEN') {
            foreach ($this->staff as $staff) {
                $this->bufferNotification([
                    'user_id' => $staff->id,
                    'shipment_id' => $shipment->id,
                    'type' => 'exception',
                    'title' => 'High severity exception: ' . $shipment->shipment_number,
                    'message' => Domain::exceptionTypeLabel($type) . ' — ' . $description,
                    'read_at' => null,
                    'created_at' => $detectedAt,
                    'updated_at' => $detectedAt,
                ]);
            }
        }
    }

    private function bufferAuditCreation(Shipment $shipment, Carbon $at): void
    {
        $this->bufferAudit([
            'user_id' => $shipment->created_by,
            'action' => 'shipment.created',
            'entity_type' => 'shipment',
            'entity_id' => $shipment->id,
            'meta' => json_encode(['shipment_number' => $shipment->shipment_number, 'lane' => $shipment->lane?->code]),
            'ip_address' => '127.0.0.1',
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        if ($shipment->current_status !== 'CREATED') {
            $this->bufferAudit([
                'user_id' => $shipment->created_by,
                'action' => 'shipment.status_changed',
                'entity_type' => 'shipment',
                'entity_id' => $shipment->id,
                'meta' => json_encode([
                    'shipment_number' => $shipment->shipment_number,
                    'to' => $shipment->current_status,
                ]),
                'ip_address' => '127.0.0.1',
                'created_at' => $shipment->updated_at ?? $at,
                'updated_at' => $shipment->updated_at ?? $at,
            ]);
        }
    }

    private function notifyCustomer(Shipment $shipment, string $type, string $title, string $message, Carbon $at, bool $unread): void
    {
        $this->bufferNotification([
            'user_id' => $shipment->customer_id,
            'shipment_id' => $shipment->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'read_at' => $unread ? null : $at->copy()->addHours(2),
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    private function bufferAudit(array $row): void
    {
        $this->auditBuffer[] = $row;
    }

    private function bufferNotification(array $row): void
    {
        $this->notificationBuffer[] = $row;
    }

    private function flushAudit(): void
    {
        $rows = collect($this->auditBuffer)->sortBy('created_at')->values();

        foreach ($rows->chunk(100) as $chunk) {
            AuditLog::insert($chunk->all());
        }

        $this->auditBuffer = [];
    }

    private function flushNotifications(): void
    {
        $rows = collect($this->notificationBuffer)
            ->map(function ($row) {
                if (! empty($row['read_at']) && $row['read_at']->greaterThan(now())) {
                    $row['read_at'] = null;
                }

                return $row;
            })
            ->sortBy('created_at')
            ->values();

        foreach ($rows->chunk(100) as $chunk) {
            AppNotification::insert($chunk->all());
        }

        $this->notificationBuffer = [];
    }
}
