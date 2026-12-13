<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class DavaoDelSurLocationsSeeder extends Seeder
{
    public function run(): void
    {
        $geoJsonPath = database_path('seeders/davao-del-sur-municipalities.geojson');

        if (! is_file($geoJsonPath)) {
            throw new RuntimeException('The Davao del Sur boundary file is missing.');
        }

        $featureCollection = json_decode(file_get_contents($geoJsonPath), true, flags: JSON_THROW_ON_ERROR);
        $features = collect($featureCollection['features'] ?? [])
            ->filter(fn (array $feature): bool => str_starts_with((string) ($feature['properties']['adm3_psgc'] ?? ''), '11024'))
            ->sortBy(fn (array $feature): string => (string) $feature['properties']['adm3_en'])
            ->values();

        if ($features->count() !== 10) {
            throw new RuntimeException('Expected all ten Davao del Sur municipalities and Digos City.');
        }

        if (! Schema::hasColumn('erp_depots', 'latitude') || ! Schema::hasColumn('erp_depots', 'longitude')) {
            throw new RuntimeException('Run migrations before seeding Davao del Sur depot locations.');
        }

        $postalCodes = [
            'Bansalan' => '8005',
            'City of Digos' => '8002',
            'Hagonoy' => '8006',
            'Kiblawan' => '8008',
            'Magsaysay' => '8004',
            'Malalag' => '8010',
            'Matanao' => '8003',
            'Padada' => '8007',
            'Santa Cruz' => '8001',
            'Sulop' => '8009',
        ];

        DB::transaction(function () use ($features, $postalCodes): void {
            $now = now();
            $regionId = DB::table('erp_regions')->where('code', 'REG-XI-DAVAO-DEL-SUR')->value('id');

            if ($regionId === null) {
                $regionId = DB::table('erp_regions')->insertGetId([
                    'code' => 'REG-XI-DAVAO-DEL-SUR',
                    'name' => 'Davao del Sur',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $zones = [];

            foreach ($features as $index => $feature) {
                $name = (string) $feature['properties']['adm3_en'];
                $geometry = $feature['geometry'];
                $zoneId = DB::table('erp_zones')
                    ->where('region_id', $regionId)
                    ->where('name', $name)
                    ->value('id');
                $attributes = [
                    'region_id' => $regionId,
                    'zone_number' => $index + 1,
                    'name' => $name,
                    'zone_group' => 'Davao del Sur Municipality',
                    'boundary_polygon' => json_encode($geometry, JSON_THROW_ON_ERROR),
                ];

                if ($zoneId === null) {
                    $zoneId = DB::table('erp_zones')->insertGetId($attributes);
                } else {
                    DB::table('erp_zones')->where('id', $zoneId)->update($attributes);
                }

                $zones[] = [
                    'id' => (int) $zoneId,
                    'name' => $name,
                    'geometry' => $geometry,
                    'number' => $index + 1,
                ];
            }

            $zoneIds = array_column($zones, 'id');
            $zonesByName = collect($zones)->keyBy('name');
            $zonesById = collect($zones)->keyBy('id');
            $legacyZones = DB::table('erp_zones')
                ->whereNotIn('id', $zoneIds)
                ->orderBy('id')
                ->get(['id']);
            $zoneMap = [];

            foreach ($legacyZones as $index => $legacyZone) {
                $zoneMap[(int) $legacyZone->id] = $zones[$index % count($zones)];
            }

            foreach (DB::table('erp_farmers')->orderBy('id')->get() as $farmer) {
                $matchingZone = $zonesByName->get($farmer->municipality ?? '');
                $targetZone = $matchingZone ?? $zoneMap[(int) ($farmer->zone_id ?? 0)] ?? null;

                if ($targetZone === null) {
                    continue;
                }

                $updates = ['zone_id' => $targetZone['id'], 'updated_at' => $now];

                if (str_starts_with((string) $farmer->national_id, 'SYN-FARM-') || $matchingZone === null) {
                    $point = $this->randomPointWithin($targetZone['geometry'], crc32('farmer-'.$farmer->id));
                    $updates += [
                        'municipality' => $targetZone['name'],
                        'province' => 'Davao del Sur',
                        'region' => 'Davao Region',
                        'postal_code' => $postalCodes[$targetZone['name']],
                        'latitude' => $point['latitude'],
                        'longitude' => $point['longitude'],
                    ];
                }

                DB::table('erp_farmers')->where('id', $farmer->id)->update($updates);
            }

            foreach (['erp_employees', 'erp_field_activities', 'erp_sales', 'erp_shifts', 'erp_staffing_actions', 'erp_user_roles'] as $table) {
                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'zone_id')) {
                    continue;
                }

                foreach ($zoneMap as $legacyZoneId => $targetZone) {
                    DB::table($table)->where('zone_id', $legacyZoneId)->update(['zone_id' => $targetZone['id']]);
                }
            }

            $legacyDepots = DB::table('erp_depots')->orderBy('id')->get();
            $depotsByZone = [];

            foreach ($legacyDepots as $index => $depot) {
                $targetZone = $zonesById->get((int) $depot->zone_id)
                    ?? $zoneMap[(int) $depot->zone_id]
                    ?? $zones[$index % count($zones)];
                $depotsByZone[$targetZone['id']][] = $depot;
            }

            $targetDepotIds = [];
            $depotMap = [];

            foreach ($zones as $zone) {
                $availableDepots = $depotsByZone[$zone['id']] ?? [];
                $zoneDepotIds = [];

                for ($slot = 1; $slot <= 10; $slot++) {
                    $depotCode = sprintf('DDS-%02d-%02d', $zone['number'], $slot);
                    $depot = $availableDepots[$slot - 1] ?? null;
                    $point = $this->randomPointWithin($zone['geometry'], crc32($depotCode));
                    $attributes = [
                        'zone_id' => $zone['id'],
                        'code' => $depotCode,
                        'name' => sprintf('%s Depot %02d', $zone['name'], $slot),
                        'facility_type' => 'distribution_depot',
                        'capacity_mt' => $depot->capacity_mt ?? 5000,
                        'latitude' => $point['latitude'],
                        'longitude' => $point['longitude'],
                        'updated_at' => $now,
                    ];

                    if ($depot === null) {
                        $depotId = (int) DB::table('erp_depots')->insertGetId([...$attributes, 'created_at' => $now]);
                    } else {
                        $depotId = (int) $depot->id;
                        DB::table('erp_depots')->where('id', $depotId)->update($attributes);
                    }

                    $zoneDepotIds[] = $depotId;
                    $targetDepotIds[] = $depotId;
                }

                foreach ($availableDepots as $index => $depot) {
                    $depotMap[(int) $depot->id] = $zoneDepotIds[$index % 10];
                }

                DB::table('erp_zones')->where('id', $zone['id'])->update(['depot_id' => $zoneDepotIds[0]]);
            }

            foreach (['erp_employees', 'erp_sales', 'erp_shifts', 'erp_user_roles'] as $table) {
                if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'depot_id')) {
                    continue;
                }

                foreach ($depotMap as $legacyDepotId => $targetDepotId) {
                    if ($legacyDepotId !== $targetDepotId) {
                        DB::table($table)->where('depot_id', $legacyDepotId)->update(['depot_id' => $targetDepotId]);
                    }
                }
            }

            $quantityColumn = Schema::hasColumn('erp_stock_levels', 'on_hand_quantity') ? 'on_hand_quantity' : 'on_hand_qty';
            $capacityColumn = Schema::hasColumn('erp_stock_levels', 'capacity_quantity') ? 'capacity_quantity' : 'capacity_qty';

            foreach ($depotMap as $legacyDepotId => $targetDepotId) {
                if ($legacyDepotId === $targetDepotId) {
                    continue;
                }

                foreach (DB::table('erp_stock_levels')->where('depot_id', $legacyDepotId)->get() as $stock) {
                    $existingStock = DB::table('erp_stock_levels')
                        ->where('depot_id', $targetDepotId)
                        ->where('batch_id', $stock->batch_id)
                        ->where('id', '!=', $stock->id)
                        ->first();

                    if ($existingStock === null) {
                        DB::table('erp_stock_levels')->where('id', $stock->id)->update(['depot_id' => $targetDepotId]);

                        continue;
                    }

                    DB::table('erp_stock_levels')->where('id', $existingStock->id)->update([
                        $quantityColumn => (float) $existingStock->{$quantityColumn} + (float) $stock->{$quantityColumn},
                        $capacityColumn => (float) ($existingStock->{$capacityColumn} ?? 0) + (float) ($stock->{$capacityColumn} ?? 0),
                        'updated_at' => $now,
                    ]);
                    DB::table('erp_stock_levels')->where('id', $stock->id)->delete();
                }
            }

            DB::table('erp_depots')->whereNotIn('id', $targetDepotIds)->delete();
            DB::table('erp_zones')->whereNotIn('id', $zoneIds)->delete();
            DB::table('erp_regions')
                ->where('id', '!=', $regionId)
                ->whereNotIn('id', DB::table('erp_zones')->select('region_id'))
                ->delete();
        });
    }

    /**
     * @param  array{type: string, coordinates: array}  $geometry
     * @return array{latitude: float, longitude: float}
     */
    private function randomPointWithin(array $geometry, int $seed): array
    {
        mt_srand($seed);
        $polygons = $geometry['type'] === 'Polygon' ? [$geometry['coordinates']] : $geometry['coordinates'];
        $outerPoints = collect($polygons)->flatMap(fn (array $rings): array => $rings[0] ?? [])->values();
        $longitudes = $outerPoints->pluck(0);
        $latitudes = $outerPoints->pluck(1);
        $minimumLongitude = (float) $longitudes->min();
        $maximumLongitude = (float) $longitudes->max();
        $minimumLatitude = (float) $latitudes->min();
        $maximumLatitude = (float) $latitudes->max();

        for ($attempt = 0; $attempt < 100000; $attempt++) {
            $longitude = $minimumLongitude + (($maximumLongitude - $minimumLongitude) * mt_rand() / mt_getrandmax());
            $latitude = $minimumLatitude + (($maximumLatitude - $minimumLatitude) * mt_rand() / mt_getrandmax());

            if ($this->geometryContains($latitude, $longitude, $geometry)) {
                return ['latitude' => round($latitude, 7), 'longitude' => round($longitude, 7)];
            }
        }

        throw new RuntimeException('Could not generate a location within a Davao del Sur boundary.');
    }

    /** @param array{type: string, coordinates: array} $geometry */
    private function geometryContains(float $latitude, float $longitude, array $geometry): bool
    {
        $polygons = $geometry['type'] === 'Polygon' ? [$geometry['coordinates']] : $geometry['coordinates'];

        foreach ($polygons as $rings) {
            if (! isset($rings[0]) || ! $this->ringContains($latitude, $longitude, $rings[0])) {
                continue;
            }

            foreach (array_slice($rings, 1) as $hole) {
                if ($this->ringContains($latitude, $longitude, $hole)) {
                    continue 2;
                }
            }

            return true;
        }

        return false;
    }

    private function ringContains(float $latitude, float $longitude, array $ring): bool
    {
        $inside = false;
        $pointCount = count($ring);

        for ($index = 0, $previous = $pointCount - 1; $index < $pointCount; $previous = $index++) {
            [$longitudeA, $latitudeA] = $ring[$index];
            [$longitudeB, $latitudeB] = $ring[$previous];

            if ((($latitudeA > $latitude) !== ($latitudeB > $latitude))
                && ($longitude < (($longitudeB - $longitudeA) * ($latitude - $latitudeA) / (($latitudeB - $latitudeA) ?: 1.0)) + $longitudeA)) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}
