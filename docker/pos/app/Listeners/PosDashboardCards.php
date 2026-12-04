<?php

namespace App\Listeners;

use Igniter\Admin\DashboardWidgets\Statistics;
use Igniter\Cart\Models\Order;

class PosDashboardCards
{
    public function registerCards(): void
    {
        Statistics::registerCards(fn(): array => [
            'pos_service_charge' => [
                'label' => 'lang:pos.dashboard_service_charge',
                'icon' => ' text-info fa fa-4x fa-percent',
                'permission' => 'Admin.Orders',
                'valueFrom' => $this->getValue(...),
            ],
            'pos_tip' => [
                'label' => 'lang:pos.dashboard_tip',
                'icon' => ' text-success fa fa-4x fa-hand-holding-dollar',
                'permission' => 'Admin.Orders',
                'valueFrom' => $this->getValue(...),
            ],
        ]);
    }

    public function getValue($code, $start, $end, callable $callback): string
    {
        $column = match ($code) {
            'pos_service_charge' => 'service_charge',
            'pos_tip' => 'tip_amount',
            default => null,
        };

        if ($column === null) {
            return currency_format(0);
        }

        // Only orders paid through the cashier flow carry service charge and tip amounts.
        $query = Order::query()
            ->join('cafenapele_pos_orders as pos', 'pos.order_id', '=', 'orders.order_id')
            ->whereNotNull('pos.payment_method');

        $callback($query);

        return currency_format($query->sum('pos.'.$column));
    }
}
