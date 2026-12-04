<?php

namespace Tests\Feature;

use App\Http\Controllers\PosController;
use Igniter\Cart\Models\Order;
use Igniter\Local\Facades\Location;
use Igniter\User\Facades\AdminAuth;
use Igniter\User\Models\User;
use Igniter\User\Models\UserGroup;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PosStaffOwnershipTest extends TestCase
{
    use DatabaseTransactions;

    public function test_another_server_cannot_mark_an_order_paid(): void
    {
        $order = $this->openOrderBy($this->staffUser());
        AdminAuth::login($this->staffUser());

        try {
            $this->markPaid($order);
            $this->fail('A server who did not open the order must not mark it paid.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('version', $exception->errors());
        }

        $this->assertFalse((bool) Order::find($order->getKey())->processed);
    }

    public function test_manager_can_mark_another_servers_order_paid(): void
    {
        $order = $this->openOrderBy($this->staffUser());
        $manager = $this->staffUser();
        $manager->groups()->attach(UserGroup::factory()->create(['user_group_name' => 'Managers']));
        AdminAuth::login($manager);

        $this->markPaid($order);

        $this->assertTrue((bool) Order::find($order->getKey())->processed);
    }

    public function test_cashier_can_mark_another_servers_order_paid(): void
    {
        $order = $this->openOrderBy($this->staffUser());
        $cashier = $this->staffUser();
        $cashier->groups()->attach(UserGroup::factory()->create(['user_group_name' => 'Cashiers']));
        AdminAuth::login($cashier);

        $this->markPaid($order);

        $this->assertTrue((bool) Order::find($order->getKey())->processed);
    }

    public function test_cashier_sees_pay_controls_but_not_edit_for_another_servers_order(): void
    {
        $this->openOrderBy($this->staffUser());
        $cashier = $this->staffUser();
        $cashier->groups()->attach(UserGroup::factory()->create(['user_group_name' => 'Cashiers']));
        AdminAuth::login($cashier);

        $orders = (new PosController)->index()->getData()['orders'];

        $this->assertTrue((bool) $orders->first()->can_pay);
        $this->assertFalse((bool) $orders->first()->can_manage);
    }

    private function markPaid(Order $order): void
    {
        $request = Request::create('/pos/orders/'.$order->getKey().'/paid', 'POST', ['version' => 1, 'payment_method' => 'cash', 'amount_tendered' => '1000']);
        $request->setLaravelSession($this->app['session']->driver());

        (new PosController)->paid($request, $order->getKey());
    }

    // The factory's bcrypt hash uses cost 10, but the test env uses BCRYPT_ROUNDS=4.
    private function staffUser(): User
    {
        return User::factory()->create(['password' => Hash::make('password')]);
    }

    private function openOrderBy(User $staff): Order
    {
        $order = Order::factory()->create(['processed' => false, 'order_date' => now()->toDateString()]);
        Location::shouldReceive('getId')->andReturn($order->location_id)->byDefault();
        Location::shouldReceive('current')->andReturnNull()->byDefault();
        Location::shouldReceive('currentOrDefault')->andReturnNull()->byDefault();
        DB::table('cafenapele_pos_orders')->insert([
            'order_id' => $order->getKey(),
            'staff_id' => $staff->getKey(),
            'draft_token' => (string) \Illuminate\Support\Str::uuid(),
            'version' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $order;
    }
}
