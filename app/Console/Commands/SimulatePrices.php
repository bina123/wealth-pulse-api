<?php

namespace App\Console\Commands;

use App\Events\PriceUpdated;
use App\Models\Asset;
use App\Models\Price;
use Illuminate\Console\Command;

class SimulatePrices extends Command
{
    /**
     * Execute the console command.
     */
    protected $signature = 'prices:simulate 
                                {--interval=1.5 : Seconds between ticks}
                                {--volatility=0.005 : Max price change per tick(0.0005=0.5%)}';

    protected $description = 'Simulate live prices updates and broadcasts via reverb';

    public function handle()
    {
        $interval = (float) $this->option('interval');
        $volatility = (float) $this->option('volatility');

        $assets = Asset::all();

        if ($assets->isEmpty()) {
            $this->error('No assets found. Run `php artisan db:seed first.');

            return Command::FAILURE;
        }

        $this->info('Starting price simulator...');
        $this->info(" Interval {$interval}s");
        $this->info(' Volatility '.($volatility * 100).'% per tick');
        $this->info(' Assets: '.$assets->count());
        $this->newLine();
        $this->info('Press Ctrl+c to stop');
        $this->newLine();

        while (true) {
            $tickCount = rand(1, 3);
            $tickAssets = $assets->random(min($tickCount, $assets->count()));

            foreach ($tickAssets as $asset) {
                $previousPrice = (float) $asset->current_price;

                // Random walk: change between -volatility and +volatility
                $changePercent = (mt_rand(-1000, 1000) / 1000) * $volatility;
                $newPrice = round($previousPrice * (1 + $changePercent), 2);

                // Floor at a sensible minimum (1% of original) so prices don't crash to zero
                if ($newPrice < $previousPrice * 0.5) {
                    $newPrice = round($previousPrice * 0.99, 2);
                }

                $changePct = round((($newPrice - $previousPrice) / $previousPrice) * 100, 2);

                $asset->update([
                    'current_price' => $newPrice,
                    'price_updated_at' => now(),
                ]);

                // Persist to price history (used later for performance chart)
                Price::create([
                    'asset_id' => $asset->id,
                    'price' => $newPrice,
                    'recorded_at' => now(),
                ]);

                PriceUpdated::dispatch(
                    $asset->symbol,
                    $newPrice,
                    $previousPrice,
                    $changePct,
                    now()->toIso8601String()
                );

                // Console output for visibility
                $arrow = $changePct >= 0 ? '↑' : '↓';
                $color = $changePct >= 0 ? 'fg=green' : 'fg=red';

                $this->line(sprintf(
                    '<%s>%s %-12s ₹%10.2f → ₹%10.2f  %+6.2f%%</>',
                    $color,
                    $arrow,
                    $asset->symbol,
                    $previousPrice,
                    $newPrice,
                    $changePct
                ));
            }

            // Sleep before next tick
            usleep((int) ($interval * 1_000_000));
        }
    }
}
