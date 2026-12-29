<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\CustomPackageResource;
use App\Filament\Resources\PaymentResource;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TripStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $today = today('Asia/Kolkata');
        $trips = fn (callable $dates) => CustomPackageResource::getEloquentQuery()->whereNull('lost_at')->whereHas('customers', $dates)
            ->distinct()->count('customers_id');
        $due = PaymentResource::getEloquentQuery()->withBalanceDue()->get();

        return [
            Stat::make('Arriving in the next 7 days', $trips(fn ($query) => $query
                ->whereDate('dateofarrival', '>=', $today)->whereDate('dateofarrival', '<=', $today->copy()->addDays(6))))
                ->description('Customers, today included')
                ->icon('heroicon-o-paper-airplane'),
            Stat::make('Travelling now', $trips(fn ($query) => $query
                ->whereDate('dateofarrival', '<=', $today)->whereDate('dateofdeparture', '>=', $today)))
                ->description('Customers on their trip today')
                ->icon('heroicon-o-map-pin'),
            Stat::make('Balance due', '₹' . number_format($due->sum(fn ($payment) => $payment->total_amount - $payment->paid_to_date)))
                ->description('On ' . $due->count() . ' part-paid ' . str('package')->plural($due->count()))
                ->icon('heroicon-o-clock'),
            Stat::make('Received this month', '₹' . number_format(PaymentResource::getEloquentQuery()
                ->where('payment_date', '>=', $today->copy()->startOfMonth()->toDateString())
                ->where('payment_date', '<', $today->copy()->startOfMonth()->addMonth()->toDateString())
                ->sum('amount_paid')))
                ->description('By payment date')
                ->icon('heroicon-o-banknotes'),
        ];
    }
}
