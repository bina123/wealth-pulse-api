<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Holding;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PortfolioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@wealthpulse.test'],
            [
                'name' => 'Demo Investor',
                'password' => Hash::make('password'),
            ]
        );

        $assets = [
            ['symbol' => 'RELIANCE', 'name' => 'Reliance Industries Ltd', 'asset_class' => 'EQUITY', 'current_price' => 2845.50],
            ['symbol' => 'TCS', 'name' => 'Tata Consultancy Services', 'asset_class' => 'EQUITY', 'current_price' => 4112.75],
            ['symbol' => 'HDFCBANK', 'name' => 'HDFC Bank Ltd', 'asset_class' => 'EQUITY', 'current_price' => 1687.20],
            ['symbol' => 'INFY', 'name' => 'Infosys Ltd', 'asset_class' => 'EQUITY', 'current_price' => 1542.80],
            ['symbol' => 'ITC', 'name' => 'ITC Ltd', 'asset_class' => 'EQUITY', 'current_price' => 442.15],
            ['symbol' => 'NIFTYBEES', 'name' => 'Nippon India ETF Nifty 50', 'asset_class' => 'MUTUAL_FUND', 'current_price' => 268.40],
            ['symbol' => 'GOLDBEES', 'name' => 'Nippon India ETF Gold BeES', 'asset_class' => 'GOLD', 'current_price' => 67.85],
            ['symbol' => 'LIQUIDBEES', 'name' => 'Nippon India ETF Liquid BeES', 'asset_class' => 'BOND', 'current_price' => 1000.04],
        ];

        foreach ($assets as $data) {
            $asset = Asset::firstOrCreate(
                ['symbol' => $data['symbol']],
                array_merge($data, ['price_updated_at' => now()])
            );

            // Skip if user already has this holding
            if (Holding::where('user_id', $user->id)->where('asset_id', $asset->id)->exists()) {
                continue;
            }

            $holding = match ($asset->symbol) {
                'RELIANCE' => ['quantity' => 50,  'avg_cost' => 2700.00],
                'TCS' => ['quantity' => 25,  'avg_cost' => 3950.00],
                'HDFCBANK' => ['quantity' => 100, 'avg_cost' => 1620.00],
                'INFY' => ['quantity' => 75,  'avg_cost' => 1480.00],
                'ITC' => ['quantity' => 200, 'avg_cost' => 415.50],
                'NIFTYBEES' => ['quantity' => 500, 'avg_cost' => 245.00],
                'GOLDBEES' => ['quantity' => 1500, 'avg_cost' => 62.10],
                'LIQUIDBEES' => ['quantity' => 50,  'avg_cost' => 1000.00],
            };

            Holding::create([
                'user_id' => $user->id,
                'asset_id' => $asset->id,
                'quantity' => $holding['quantity'],
                'avg_cost' => $holding['avg_cost'],
                'purchased_at' => now()->subDays(rand(30, 365)),
            ]);
        }
        $this->command->info('Seeded user demo@wealthpulse.test (password: password)');
        $this->command->info('Seeded '.count($assets).' assets and holdings');
    }
}
