<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('PRAGMA foreign_keys = OFF');

        DB::transaction(function (): void {
            if (! Schema::hasColumn('erp_zones', 'depot_id')) {
                Schema::table('erp_zones', function (Blueprint $table): void {
                    $table->unsignedBigInteger('depot_id')->nullable();
                });
            }

            $zoneIds = DB::table('erp_zones')->orderBy('id')->pluck('id')->all();
            $depotIds = DB::table('erp_depots')->orderBy('id')->pluck('id')->all();

            if (count($zoneIds) < 6 || count($depotIds) < 3) {
                return;
            }

            $keptZoneIds = array_slice($zoneIds, 0, 6);
            $keptDepotIds = array_slice($depotIds, 0, 3);

            foreach ($zoneIds as $index => $zoneId) {
                $targetZoneId = $keptZoneIds[$index % 6];

                foreach (['erp_farmers', 'erp_employees', 'erp_field_activities', 'erp_sales', 'erp_shifts', 'erp_staffing_actions'] as $table) {
                    if (Schema::hasTable($table) && Schema::hasColumn($table, 'zone_id')) {
                        DB::table($table)->where('zone_id', $zoneId)->update(['zone_id' => $targetZoneId]);
                    }
                }
            }

            foreach ($keptZoneIds as $index => $zoneId) {
                DB::table('erp_zones')->where('id', $zoneId)->update([
                    'name' => 'Service Zone '.($index + 1),
                    'zone_number' => $index + 1,
                    'depot_id' => $keptDepotIds[intdiv($index, 2)],
                ]);
            }

            DB::table('erp_depots')->where('id', $keptDepotIds[0])->update(['zone_id' => $keptZoneIds[0]]);
            DB::table('erp_depots')->where('id', $keptDepotIds[1])->update(['zone_id' => $keptZoneIds[2]]);
            DB::table('erp_depots')->where('id', $keptDepotIds[2])->update(['zone_id' => $keptZoneIds[4]]);

            foreach ($depotIds as $index => $depotId) {
                DB::table('erp_depots')->where('id', $depotId)->update([
                    'zone_id' => $keptZoneIds[$index % 6],
                ]);
            }

            foreach ($depotIds as $index => $depotId) {
                $targetDepotId = $keptDepotIds[$index % 3];

                foreach (['erp_employees', 'erp_sales', 'erp_shifts'] as $table) {
                    if (Schema::hasTable($table) && Schema::hasColumn($table, 'depot_id')) {
                        DB::table($table)->where('depot_id', $depotId)->update(['depot_id' => $targetDepotId]);
                    }
                }

                if ($table = 'erp_stock_levels') {
                    $stockRows = DB::table($table)->where('depot_id', $depotId)->get();
                    foreach ($stockRows as $stock) {
                        $existing = DB::table($table)
                            ->where('depot_id', $targetDepotId)
                            ->where('batch_id', $stock->batch_id)
                            ->where('id', '!=', $stock->id)
                            ->first();

                        if ($existing === null) {
                            DB::table($table)->where('id', $stock->id)->update(['depot_id' => $targetDepotId]);

                            continue;
                        }

                        DB::table($table)->where('id', $existing->id)->update([
                            'on_hand_quantity' => (float) $existing->on_hand_quantity + (float) $stock->on_hand_quantity,
                            'capacity_quantity' => (float) ($existing->capacity_quantity ?? 0) + (float) ($stock->capacity_quantity ?? 0),
                            'updated_at' => now(),
                        ]);
                        DB::table($table)->where('id', $stock->id)->delete();
                    }
                }
            }

            DB::table('erp_depots')->whereIn('id', array_slice($depotIds, 3))->delete();
            DB::table('erp_zones')->whereIn('id', array_slice($zoneIds, 6))->delete();
        });

        DB::statement('PRAGMA foreign_keys = ON');
    }

    public function down(): void
    {
        if (Schema::hasColumn('erp_zones', 'depot_id')) {
            Schema::table('erp_zones', function (Blueprint $table): void {
                $table->dropForeign(['depot_id']);
                $table->dropColumn('depot_id');
            });
        }
    }
};
