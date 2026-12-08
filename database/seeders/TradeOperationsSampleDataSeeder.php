<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TradeOperationsSampleDataSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::table('erp_shipments')->exists() || DB::table('erp_trade_compliance_records')->exists()) {
            $this->command?->info('Trade operations sample data already exists.');

            return;
        }

        $now = now();
        $contracts = DB::table('erp_trade_contracts')->orderBy('id')->get(['id', 'counterparty', 'volume_quantity']);
        $shipments = [];
        $compliance = [];
        $modes = ['Vessel', 'Rail', 'Truck'];
        $statuses = ['in_transit', 'planned', 'arrived'];
        $documentTypes = ['Letter of credit', 'Bill of lading', 'Certificate of origin', 'Counterparty screening'];

        foreach ($contracts->take(12) as $index => $contract) {
            $shipments[] = [
                'contract_id' => $contract->id,
                'reference' => 'SHP-'.str_pad((string) ($index + 1), 5, '0', STR_PAD_LEFT),
                'transport_mode' => $modes[$index % count($modes)],
                'origin' => 'Davao Sugar Central Depot '.(($index % 3) + 1),
                'destination' => ['Cebu Port', 'Manila Port', 'Cagayan de Oro Hub'][$index % 3],
                'estimated_arrival' => now()->addDays(($index * 4) - 5)->toDateString(),
                'cargo_quantity' => (float) ($contract->volume_quantity ?? 0),
                'status' => $statuses[$index % count($statuses)],
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $compliance[] = [
                'contract_id' => $contract->id,
                'document_type' => $documentTypes[$index % count($documentTypes)],
                'counterparty' => $contract->counterparty ?? 'Trade counterparty '.($index + 1),
                'status' => $index % 5 === 0 ? 'requires_review' : ($index % 3 === 0 ? 'approved' : 'pending'),
                'due_date' => now()->addDays(($index * 5) + 7)->toDateString(),
                'notes' => 'Sample trade compliance record for dashboard monitoring.',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($shipments !== []) {
            DB::table('erp_shipments')->insert($shipments);
            DB::table('erp_trade_compliance_records')->insert($compliance);
        }

        $this->command?->info('Added '.count($shipments).' shipment and compliance records.');
    }
}
