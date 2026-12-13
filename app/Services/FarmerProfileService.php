<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FarmerProfileService
{
    private ?Collection $serviceZones = null;

    /**
     * @return array<string, string>
     */
    public function postalCodesByMunicipality(): array
    {
        return [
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
    }

    /**
     * @return list<string>
     */
    public function missingFields(object $farmer): array
    {
        $requiredFields = [
            'full_name' => 'Full name',
            'phone' => 'Phone number',
            'house_address' => 'House or farm address',
            'barangay' => 'Barangay',
            'municipality' => 'Municipality or city',
            'postal_code' => 'Postal code',
            'latitude' => 'Farm latitude',
            'longitude' => 'Farm longitude',
        ];

        $missingFields = collect($requiredFields)
            ->filter(fn (string $label, string $field): bool => blank($farmer->{$field} ?? null))
            ->values()
            ->all();

        if (! blank($farmer->latitude ?? null)
            && ! blank($farmer->longitude ?? null)
            && $this->zoneAtCoordinates((float) $farmer->latitude, (float) $farmer->longitude) === null) {
            $missingFields[] = 'Farm coordinates must be inside a Davao del Sur municipality or Digos City';
        }

        return $missingFields;
    }

    public function isProfileComplete(object $farmer): bool
    {
        return $this->missingFields($farmer) === [];
    }

    public function zoneAtCoordinates(float $latitude, float $longitude): ?int
    {
        $zones = $this->serviceZones ??= DB::table('erp_zones')
            ->where('zone_group', 'Davao del Sur Municipality')
            ->whereNotNull('boundary_polygon')
            ->get(['id', 'boundary_polygon']);

        if ($zones->isEmpty()) {
            return null;
        }

        foreach ($zones as $zone) {
            $polygon = json_decode((string) $zone->boundary_polygon, true);

            $polygons = $this->normalizePolygons($polygon);

            if ($polygons === []) {
                continue;
            }

            foreach ($polygons as $rings) {
                if ($this->containsPolygon($latitude, $longitude, $rings)) {
                    return (int) $zone->id;
                }
            }
        }

        return null;
    }

    /**
     * @return list<list<list<array{latitude: float, longitude: float}>>>
     */
    private function normalizePolygons(mixed $polygon): array
    {
        if (is_array($polygon) && array_is_list($polygon) && $this->isValidRing($polygon)) {
            return [[$polygon]];
        }

        if (! is_array($polygon) || ! isset($polygon['type'], $polygon['coordinates']) || ! is_array($polygon['coordinates'])) {
            return [];
        }

        $coordinatePolygons = match ($polygon['type']) {
            'Polygon' => [$polygon['coordinates']],
            'MultiPolygon' => $polygon['coordinates'],
            default => [],
        };

        $polygons = [];

        foreach ($coordinatePolygons as $coordinateRings) {
            if (! is_array($coordinateRings) || $coordinateRings === []) {
                continue;
            }

            $rings = [];

            foreach ($coordinateRings as $coordinateRing) {
                if (! is_array($coordinateRing) || count($coordinateRing) < 4) {
                    $rings = [];

                    break;
                }

                $ring = [];

                foreach ($coordinateRing as $point) {
                    if (! is_array($point) || ! isset($point[0], $point[1]) || ! is_numeric($point[0]) || ! is_numeric($point[1])) {
                        $ring = [];

                        break;
                    }

                    $longitude = (float) $point[0];
                    $latitude = (float) $point[1];

                    if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
                        $ring = [];

                        break;
                    }

                    $ring[] = ['latitude' => $latitude, 'longitude' => $longitude];
                }

                if ($ring === []) {
                    $rings = [];

                    break;
                }

                $rings[] = $ring;
            }

            if ($rings !== []) {
                $polygons[] = $rings;
            }
        }

        return $polygons;
    }

    /** @param list<list<array{latitude: float, longitude: float}>> $rings */
    private function containsPolygon(float $latitude, float $longitude, array $rings): bool
    {
        if (! isset($rings[0]) || ! $this->containsRing($latitude, $longitude, $rings[0])) {
            return false;
        }

        foreach (array_slice($rings, 1) as $hole) {
            if ($this->containsRing($latitude, $longitude, $hole)) {
                return false;
            }
        }

        return true;
    }

    /** @param list<array{latitude: float, longitude: float}> $ring */
    private function containsRing(float $latitude, float $longitude, array $ring): bool
    {
        $inside = false;
        $previousIndex = count($ring) - 1;

        foreach ($ring as $index => $point) {
            $pointLatitude = (float) $point['latitude'];
            $pointLongitude = (float) $point['longitude'];
            $previousLatitude = (float) $ring[$previousIndex]['latitude'];
            $previousLongitude = (float) $ring[$previousIndex]['longitude'];

            if ($this->isOnSegment($latitude, $longitude, $previousLatitude, $previousLongitude, $pointLatitude, $pointLongitude)) {
                return true;
            }

            $crosses = (($pointLongitude > $longitude) !== ($previousLongitude > $longitude))
                && ($latitude < (($previousLatitude - $pointLatitude) * ($longitude - $pointLongitude) / (($previousLongitude - $pointLongitude) ?: 0.000000001)) + $pointLatitude);

            if ($crosses) {
                $inside = ! $inside;
            }

            $previousIndex = $index;
        }

        return $inside;
    }

    private function isOnSegment(float $latitude, float $longitude, float $startLatitude, float $startLongitude, float $endLatitude, float $endLongitude): bool
    {
        $crossProduct = (($latitude - $startLatitude) * ($endLongitude - $startLongitude))
            - (($longitude - $startLongitude) * ($endLatitude - $startLatitude));

        if (abs($crossProduct) > 0.000000001) {
            return false;
        }

        return $longitude >= min($startLongitude, $endLongitude) - 0.000000001
            && $longitude <= max($startLongitude, $endLongitude) + 0.000000001
            && $latitude >= min($startLatitude, $endLatitude) - 0.000000001
            && $latitude <= max($startLatitude, $endLatitude) + 0.000000001;
    }

    /** @param list<mixed> $ring */
    private function isValidRing(array $ring): bool
    {
        if (count($ring) < 3) {
            return false;
        }

        foreach ($ring as $point) {
            if (! is_array($point)
                || ! isset($point['latitude'], $point['longitude'])
                || ! is_numeric($point['latitude'])
                || ! is_numeric($point['longitude'])
                || (float) $point['latitude'] < -90
                || (float) $point['latitude'] > 90
                || (float) $point['longitude'] < -180
                || (float) $point['longitude'] > 180) {
                return false;
            }
        }

        return true;
    }
}
