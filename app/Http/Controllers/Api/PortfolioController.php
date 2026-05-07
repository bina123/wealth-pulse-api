<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Price;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortfolioController extends Controller
{
    /**
     * Return the current user's full portfolio with holdings,
     * computed values, and allocation breakdown.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $holdings = $user->holdings()->with('asset')->get();

        $totalValue = 0;
        $totalCost = 0;

        foreach ($holdings as $h) {
            $totalValue += (float) $h->quantity * (float) $h->asset->current_price;
            $totalCost += (float) $h->quantity * (float) $h->avg_cost;
        }

        $totalPnl = $totalValue - $totalCost;
        $totalPnlPct = $totalCost > 0 ? round(($totalPnl / $totalCost) * 100, 2) : 0;

        $allocationMap = [];
        foreach ($holdings as $h) {
            $class = $h->asset->asset_class;
            $value = (float) $h->quantity * (float) $h->asset->current_price;

            if (! isset($allocationMap[$class])) {
                $allocationMap[$class] = 0;
            }
            $allocationMap[$class] += $value;
        }

        $allocation = [];
        foreach ($allocationMap as $class => $value) {
            $allocation[] = [
                'asset_class' => $class,
                'value' => round($value, 2),
                'percent' => $totalValue > 0 ? round(($value / $totalValue) * 100, 2) : 0,
            ];
        }

        return response()->json([
            'summary' => [
                'total_value' => round($totalValue, 2),
                'total_cost' => round($totalCost, 2),
                'total_pnl' => round($totalPnl, 2),
                'total_pnl_pct' => $totalPnlPct,
                'holdings_count' => $holdings->count(),
            ],
            'allocation' => $allocation,
            'holdings' => $holdings->map(function ($h) {

                $currentValue = (float) $h->quantity * (float) $h->asset->current_price;
                $costBasis = (float) $h->quantity * (float) $h->avg_cost;
                $pnl = $currentValue - $costBasis;
                $pnlPct = $costBasis > 0 ? round(($pnl / $costBasis) * 100, 2) : 0;

                return [
                    'id' => $h->id,
                    'symbol' => $h->asset->symbol,
                    'name' => $h->asset->name,
                    'asset_class' => $h->asset->asset_class,
                    'quantity' => (float) $h->quantity,
                    'avg_cost' => (float) $h->avg_cost,
                    'current_price' => (float) $h->asset->current_price,
                    'current_value' => round($currentValue, 2),
                    'cost_basis' => round($costBasis, 2),
                    'unrealized_pnl' => round($pnl, 2),
                    'unrealized_pnl_pct' => $pnlPct,
                ];
            }),
        ]);
    }

    /**
     * Return historical portfolio value as a time series.
     * Used by the frontend line chart.
     */
    public function performance(Request $request): JsonResponse
    {
        $user = request()->user();
        $hours = (int) $request->query('hours', 1);
        $bucketCount = 60; // 60 points across the period

        $holdings = $user->holdings()->with('asset')->get();

        if ($holdings->isEmpty()) {
            return response()->json(['points' => []]);
        }

        $assetIds = $holdings->pluck('asset_id')->all();
        $cutOff = now()->subHours($hours);

        $priceRows = Price::query()
            ->whereIn('asset_id', $assetIds)
            ->where('recorded_at', '>=', $cutOff)
            ->orderBy('recorded_at')
            ->get(['asset_id', 'price', 'recorded_at']);

        if ($priceRows->isEmpty()) {
            $totalValue = 0;
            foreach ($holdings as $h) {
                $totalValue += (float) $h->quantity * (float) $h->asset->current_price;
            }

            return response()->json([
                'points' => [
                    ['timestamps' => now()->toIso8601String(), 'value' => round($totalValue, 2)],
                ],
            ]);
        }

        // Determin time buckets for downsampling
        $startTime = $priceRows->first()->recorded_at;
        $endTime = now();
        $totalSeconds = $endTime->diffInSeconds($startTime);
        $bucketSizeSeconds = max(1, (int) ($totalSeconds / $bucketCount));

        // Track running price per asset (start with the avg cost as a fallback,
        // overwritten by the first known price)

        $latestPrices = [];
        foreach ($holdings as $h) {
            $latestPrices[$h->asset_id] = (float) $h->avg_cost;
        }

        // Quantity per asset (constant across the window — we don't track buys/sells)
        $quantities = [];
        foreach ($holdings as $h) {
            $quantities[$h->asset_id] = (float) $h->quantity;
        }

        // Walk through price history and emit a portfolio-value point per bucket
        $points = [];
        $nextEmitAt = $startTime->copy();
        $rowIndex = 0;

        while ($nextEmitAt->lessThanOrEqualTo($endTime)) {
            while (
                $rowIndex < $priceRows->count() &&
                $priceRows[$rowIndex]->recorded_at->lessThanOrEqualTo($nextEmitAt)
            ) {
                $row = $priceRows[$rowIndex];
                $latestPrices[$row->asset_id] = (float) $row->price;
                $rowIndex++;
            }

            // Compute portfolio value at this bucket
            $value = 0;
            foreach ($quantities as $assetId => $quantity) {
                $value += $quantity * ($latestPrices[$assetId] ?? 0);
            }

            $points[] = [
                'timestamp' => $nextEmitAt->toIso8601String(),
                'value' => round($value, 2),
            ];

            $nextEmitAt->addSeconds($bucketSizeSeconds);
        }

        return response()->json(['points' => $points]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
