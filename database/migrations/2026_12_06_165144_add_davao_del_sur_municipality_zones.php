<?php

/**
 * Davao del Sur boundaries adapted from faeldon/philippines-json-maps (NAMRIA/PSA boundaries via OCHA COD-AB).
 * Boundary data is CC BY-IGO; source: https://github.com/faeldon/philippines-json-maps.
 */
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $geoJsonPath = database_path('seeders/davao-del-sur-municipalities.geojson');

        if (! is_file($geoJsonPath)) {
            throw new RuntimeException('The Davao del Sur municipality boundary data file is missing.');
        }

        $featureCollection = json_decode(file_get_contents($geoJsonPath), true, flags: JSON_THROW_ON_ERROR);
        $features = collect($featureCollection['features'] ?? [])
            ->filter(fn (array $feature): bool => str_starts_with((string) ($feature['properties']['adm3_psgc'] ?? ''), '11024'))
            ->values();

        if ($features->count() !== 10) {
            throw new RuntimeException('Expected boundary data for all ten Davao del Sur municipalities and Digos City.');
        }

        DB::transaction(function () use ($features): void {
            $regionId = DB::table('erp_regions')->where('code', 'REG-XI-DAVAO-DEL-SUR')->value('id');

            if ($regionId === null) {
                $regionId = DB::table('erp_regions')->insertGetId([
                    'code' => 'REG-XI-DAVAO-DEL-SUR',
                    'name' => 'Davao del Sur',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $nextZoneNumber = (int) DB::table('erp_zones')->where('region_id', $regionId)->max('zone_number');

            foreach ($features as $feature) {
                $name = (string) $feature['properties']['adm3_en'];

                DB::table('erp_zones')->insert([
                    'region_id' => $regionId,
                    'zone_number' => ++$nextZoneNumber,
                    'name' => $name,
                    'zone_group' => 'Davao del Sur Municipality',
                    'boundary_polygon' => json_encode($feature['geometry'], JSON_THROW_ON_ERROR),
                ]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $regionId = DB::table('erp_regions')->where('code', 'REG-XI-DAVAO-DEL-SUR')->value('id');

        if ($regionId === null) {
            return;
        }

        $zoneIds = DB::table('erp_zones')
            ->where('region_id', $regionId)
            ->where('zone_group', 'Davao del Sur Municipality')
            ->pluck('id');

        foreach (['erp_depots', 'erp_user_roles', 'erp_farmers', 'erp_sales', 'erp_employees', 'erp_shifts', 'erp_staffing_actions', 'erp_field_activities'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'zone_id') && DB::table($table)->whereIn('zone_id', $zoneIds)->exists()) {
                throw new RuntimeException('Davao del Sur zones are in use and cannot be removed by rolling back this migration.');
            }
        }

        DB::table('erp_zones')->whereIn('id', $zoneIds)->delete();

        if (DB::table('erp_zones')->where('region_id', $regionId)->doesntExist()) {
            DB::table('erp_regions')->where('id', $regionId)->delete();
        }
    }
};
