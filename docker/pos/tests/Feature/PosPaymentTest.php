<?php

namespace Tests\Feature;

use App\Http\Controllers\PosController;
use App\Listeners\PosDashboardCards;
use Igniter\Cart\Models\Order;
use Igniter\Local\Facades\Location;
use Igniter\System\Models\Settings;
use Igniter\User\Facades\AdminAuth;
use Igniter\User\Models\User;
use Igniter\User\Models\UserGroup;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PosPaymentTest extends TestCase
{
    use DatabaseTransactions;

    public function test_service_charge_of_ten_percent_is_added_to_the_amount_due(): void
    {
        $order = $this->cashierOrder(100);

        $this->markPaid($order, ['amount_tendered' => '110']);

        $pos = $this->posRow($order);
        $this->assertTrue((bool) Order::find($order->getKey())->processed);
        $this->assertEquals(10.0, (float) $pos->service_charge);
        $this->assertFalse((bool) $pos->service_charge_waived);
        $this->assertEquals(0.0, (float) $pos->tip_amount);
        $this->assertSame('pix', $pos->payment_method);
    }

    public function test_service_charge_percentage_comes_from_the_admin_setting(): void
    {
        Settings::set('pos_service_charge', 15);
        $order = $this->cashierOrder(100);

        $this->markPaid($order, ['amount_tendered' => '115']);

        $this->assertEquals(15.0, (float) $this->posRow($order)->service_charge);
    }

    public function test_waived_service_charge_is_not_added(): void
    {
        $order = $this->cashierOrder(100);

        $this->markPaid($order, ['waive_service_charge' => '1', 'amount_tendered' => '100']);

        $pos = $this->posRow($order);
        $this->assertEquals(0.0, (float) $pos->service_charge);
        $this->assertTrue((bool) $pos->service_charge_waived);
        $this->assertEquals(0.0, (float) $pos->tip_amount);
    }

    public function test_amount_above_the_total_is_recorded_as_a_tip(): void
    {
        $order = $this->cashierOrder(100);

        $this->markPaid($order, ['amount_tendered' => '125']);

        $this->assertEquals(15.0, (float) $this->posRow($order)->tip_amount);
    }

    public function test_amount_below_the_total_due_is_rejected(): void
    {
        $order = $this->cashierOrder(100);

        try {
            $this->markPaid($order, ['amount_tendered' => '105']);
            $this->fail('Payment below the total due, including service charge, must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('version', $exception->errors());
        }

        $this->assertFalse((bool) Order::find($order->getKey())->processed);
    }

    public function test_blank_amount_received_is_rejected(): void
    {
        $order = $this->cashierOrder(100);

        $this->expectException(ValidationException::class);

        $this->markPaid($order, ['amount_tendered' => '']);
    }

    public function test_mixture_payment_and_notes_are_stored(): void
    {
        $order = $this->cashierOrder(100);

        $this->markPaid($order, ['payment_method' => 'mixture', 'amount_tendered' => '110', 'notes' => 'Card 60, cash 50']);

        $pos = $this->posRow($order);
        $this->assertSame('mixture', $pos->payment_method);
        $this->assertSame('Card 60, cash 50', $pos->payment_notes);
    }

    public function test_unknown_payment_method_is_rejected(): void
    {
        $order = $this->cashierOrder(100);

        $this->expectException(ValidationException::class);

        $this->markPaid($order, ['payment_method' => 'bitcoin']);
    }

    public function test_dashboard_cards_total_service_charge_and_tips_of_paid_orders_only(): void
    {
        $paid = $this->cashierOrder(100);
        $this->markPaid($paid, ['amount_tendered' => '125']);
        $waived = $this->cashierOrder(100);
        $this->markPaid($waived, ['waive_service_charge' => '1', 'amount_tendered' => '100']);
        $unpaid = $this->cashierOrder(100);

        $cards = new PosDashboardCards;
        $noScope = fn($query) => $query->whereIn('orders.order_id', [$paid->getKey(), $waived->getKey(), $unpaid->getKey()]);

        $this->assertSame(currency_format(10), $cards->getValue('pos_service_charge', null, null, $noScope));
        $this->assertSame(currency_format(15), $cards->getValue('pos_tip', null, null, $noScope));
    }

    private function markPaid(Order $order, array $input = []): void
    {
        $payload = array_merge(['version' => 1, 'payment_method' => 'pix'], $input);
        $request = Request::create('/pos/orders/'.$order->getKey().'/paid', 'POST', $payload);
        $request->setLaravelSession($this->app['session']->driver());

        (new PosController)->paid($request, $order->getKey());
    }

    private function posRow(Order $order): object
    {
        return DB::table('cafenapele_pos_orders')->where('order_id', $order->getKey())->first();
    }

    private function cashierOrder(float $total): Order
    {
        $waiter = User::factory()->create(['password' => Hash::make('password')]);
        $cashier = User::factory()->create(['password' => Hash::make('password')]);
        $cashier->groups()->attach(UserGroup::factory()->create(['user_group_name' => 'Cashiers']));
        AdminAuth::login($cashier);

        $order = Order::factory()->create(['processed' => false]);
        DB::table('orders')->where('order_id', $order->getKey())->update(['order_total' => $total]);
        Location::shouldReceive('getId')->andReturn($order->location_id)->byDefault();
        Location::shouldReceive('current')->andReturnNull()->byDefault();
        Location::shouldReceive('currentOrDefault')->andReturnNull()->byDefault();
        DB::table('cafenapele_pos_orders')->insert([
            'order_id' => $order->getKey(),
            'staff_id' => $waiter->getKey(),
            'draft_token' => (string) Str::uuid(),
            'version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $order;
    }
}
