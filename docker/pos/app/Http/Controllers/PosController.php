<?php

namespace App\Http\Controllers;

use App\Models\PosOrder;
use App\Models\PosStock;
use Igniter\Cart\Classes\CartManager;
use Igniter\Cart\Classes\OrderManager;
use Igniter\Cart\Models\Menu;
use Igniter\Cart\Models\MenuItemOptionValue;
use Igniter\Cart\Models\MenuOptionValue;
use Igniter\Cart\Models\Order;
use Igniter\Cart\Models\Stock;
use Igniter\Local\Facades\Location;
use Igniter\Reservation\Models\DiningTable;
use Igniter\User\Facades\AdminAuth;
use Igniter\User\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    private const array MANAGER_GROUPS = ['managers', 'owners'];

    private const array CASHIER_GROUPS = ['cashiers'];

    public const array PAYMENT_METHODS = ['pix', 'credit_card', 'debit_card', 'cash', 'mixture'];

    public function index(): View
    {
        $orders = DB::table('cafenapele_pos_orders as pos')
            ->join('orders', 'orders.order_id', '=', 'pos.order_id')
            ->leftJoin('dining_tables', 'dining_tables.id', '=', 'pos.dining_table_id')
            ->leftJoin('admin_users as staff', 'staff.user_id', '=', 'pos.staff_id')
            ->where('orders.location_id', Location::getId())
            ->whereDate('orders.order_date', today())
            ->select('orders.order_id', 'orders.first_name', 'orders.order_total', 'orders.processed',
                'pos.version', 'pos.staff_id', 'pos.dining_table_id', 'dining_tables.name as table_name',
                'pos.payment_method', 'pos.service_charge', 'pos.tip_amount', 'pos.amount_tendered', 'pos.payment_notes',
                'staff.name as staff_name')
            ->orderBy('orders.processed')->orderByDesc('orders.order_id')->get()
            ->map(function ($order): object {
                $order->can_manage = $this->canManageOrder($order->staff_id);
                $order->can_pay = $this->canPayOrder($order->staff_id);
                $order->items = self::orderItems($order->order_id);
                $order->bill = $this->bill($order, $order);

                return $order;
            });

        return view('pos.orders', ['orders' => $orders, 'paymentMethods' => self::PAYMENT_METHODS]);
    }

    public function show(int $order): View
    {
        $pos = DB::table('cafenapele_pos_orders')->where('order_id', $order)->first();
        $orderRow = DB::table('orders')->where('order_id', $order)
            ->where('location_id', Location::getId())->first();
        abort_unless($pos && $orderRow, 404);

        return view('pos.order', [
            'order' => $orderRow,
            'pos' => $pos,
            'tableName' => $pos->dining_table_id
                ? DB::table('dining_tables')->where('id', $pos->dining_table_id)->value('name') ?? __('pos.removed_table')
                : null,
            'items' => self::orderItems($order),
            'bill' => $this->bill($orderRow, $pos),
        ]);
    }

    private function serviceChargeRate(): float
    {
        return max(0.0, (float) setting('pos_service_charge', 10)) / 100;
    }

    private function bill(object $order, object $pos): array
    {
        $base = round((float) $order->order_total, 2);
        $rate = $this->serviceChargeRate();
        $service = $order->processed
            ? round((float) $pos->service_charge, 2)
            : round($base * $rate, 2);

        return [
            'base' => $base,
            'service' => $service,
            'total' => round($base + $service, 2),
            'tip' => round((float) $pos->tip_amount, 2),
            'tendered' => $pos->amount_tendered === null ? null : round((float) $pos->amount_tendered, 2),
            'rate' => $rate,
            'symbol' => trim(preg_replace('/[\d.,\s\x{00A0}]+/u', '', currency_format(0))),
        ];
    }

    private function canManageOrder(?int $staffId): bool
    {
        $staff = AdminAuth::user();
        if (!$staff) {
            return false;
        }
        if ($staff->isSuperUser() || ($staffId !== null && (int) $staffId === (int) $staff->getKey())) {
            return true;
        }

        return $this->inGroups(self::MANAGER_GROUPS);
    }

    private function canPayOrder(?int $staffId): bool
    {
        if (!AdminAuth::user()) {
            return false;
        }

        return $this->canManageOrder($staffId) || $this->inGroups(self::CASHIER_GROUPS);
    }

    private function inGroups(array $groups): bool
    {
        $staff = AdminAuth::user();

        return $staff && $staff->groups
            ->pluck('user_group_name')
            ->contains(fn (string $group): bool => in_array(strtolower($group), $groups, true));
    }

    public static function tables(int $locationId): array
    {
        return DiningTable::query()
            ->where('is_enabled', true)
            ->whereHas('dining_area', fn ($query) => $query->where('location_id', $locationId))
            ->orderBy('name')->pluck('name', 'id')->all();
    }

    public static function draftToken(Request $request): string
    {
        if (!$request->session()->has('pos.token')) {
            $request->session()->put('pos.token', (string) Str::uuid());
        }

        return $request->session()->get('pos.token');
    }

    public function newOrder(Request $request, CartManager $cartManager): RedirectResponse
    {
        $cartManager->getCart()->destroy();
        $request->session()->forget('pos');

        return redirect(restaurant_url('local/menus'));
    }

    public function edit(Request $request, int $order, CartManager $cartManager): RedirectResponse
    {
        $pos = DB::table('cafenapele_pos_orders')->where('order_id', $order)->first();
        $existing = Order::findOrFail($order);
        abort_unless($pos && (int) $existing->location_id === (int) Location::getId(), 404);
        if ($existing->processed) {
            return redirect()->route('pos.orders')->with('error', __('pos.paid_order_not_editable'));
        }
        if (!$this->canManageOrder($pos->staff_id)) {
            return redirect()->route('pos.orders')->with('error', __('pos.not_order_owner_edit'));
        }
        if ($cartManager->getCart()->count()) {
            return redirect()->route('pos.orders')->with('error', __('pos.finish_menu_items_first'));
        }

        $request->session()->put('pos', [
            'order_id' => $order,
            'version' => $pos->version,
            'token' => (string) Str::uuid(),
            'name' => $existing->first_name,
            'table_id' => $pos->dining_table_id,
        ]);

        return redirect(restaurant_url('local/menus'));
    }

    public function save(Request $request, CartManager $cartManager, OrderManager $orderManager): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:32'],
            'table_id' => ['nullable', 'integer', 'min:1'],
            'token' => ['required', 'uuid'],
            'order_id' => ['nullable', 'integer', 'min:1'],
            'version' => ['nullable', 'required_with:order_id', 'integer', 'min:1'],
        ]);
        if (Auth::check()) {
            throw ValidationException::withMessages(['name' => __('pos.customer_session_active')]);
        }
        $staff = AdminAuth::user();
        if (!$staff) {
            throw ValidationException::withMessages(['name' => __('pos.staff_login_required')]);
        }
        $staffId = $staff->getKey();
        if ($data['token'] !== $request->session()->get('pos.token')) {
            throw ValidationException::withMessages(['name' => __('pos.stale_cart_reload_page')]);
        }
        if ((int) ($data['order_id'] ?? 0) !== (int) $request->session()->get('pos.order_id', 0)
            || (int) ($data['version'] ?? 0) !== (int) $request->session()->get('pos.version', 0)) {
            throw ValidationException::withMessages(['name' => __('pos.stale_cart_reload_order')]);
        }
        if (!empty($data['table_id']) && !array_key_exists($data['table_id'], self::tables(Location::getId()))) {
            throw ValidationException::withMessages(['table_id' => __('pos.select_available_table')]);
        }
        $cart = $cartManager->getCart();
        $hasItems = $cart->count() > 0;
        if (!$hasItems && empty($data['order_id'])) {
            throw ValidationException::withMessages(['name' => __('pos.add_item_before_order')]);
        }
        if ($hasItems) {
            $cartManager->validateContents();
            $cartManager->validateLocation();
            $cartManager->validateOrderTime();
        }

        DB::transaction(function () use ($data, $orderManager, $staffId, $cart, $hasItems): void {
            $id = $data['order_id'] ?? null;
            if ($id) {
                $pos = DB::table('cafenapele_pos_orders')->where('order_id', $id)->lockForUpdate()->first();
                $order = Order::whereKey($id)->lockForUpdate()->firstOrFail();
                if (!$pos || $order->processed
                    || (int) $pos->version !== (int) $data['version']) {
                    throw ValidationException::withMessages(['name' => __('pos.order_changed_or_paid')]);
                }
                if (!$this->canManageOrder($pos->staff_id)) {
                    throw ValidationException::withMessages(['name' => __('pos.not_order_owner_change')]);
                }
                abort_unless((int) $order->location_id === (int) Location::getId(), 404);
            } else {
                if (DB::table('cafenapele_pos_orders')->where('draft_token', $data['token'])->exists()) {
                    return;
                }
                $order = new Order(['first_name' => $data['name'], 'last_name' => '', 'email' => '', 'telephone' => '']);
                $orderManager->applyRequiredAttributes($order);
                $order->save();
                $statusId = setting('default_order_status');
                if (!$statusId || !$order->updateOrderStatus($statusId, ['notify' => false])) {
                    throw ValidationException::withMessages(['name' => __('pos.default_status_missing')]);
                }
            }

            if (!$id) {
                $orderManager->saveOrder($order, ['first_name' => $data['name'], 'last_name' => '']);
            } else {
                $order->update(['first_name' => $data['name'], 'last_name' => '']);
                if ($hasItems) {
                    $this->appendItems($order, $cart->content()->all());
                }
            }
            if ($id) {
                DB::table('cafenapele_pos_orders')->where('order_id', $id)->update([
                    'dining_table_id' => $data['table_id'] ?? null,
                    'version' => $pos->version + 1,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('cafenapele_pos_orders')->insert([
                    'order_id' => $order->getKey(),
                    'dining_table_id' => $data['table_id'] ?? null,
                    'staff_id' => $staffId,
                    'draft_token' => $data['token'],
                    'version' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }, 3);

        $cartManager->getCart()->destroy();
        $request->session()->forget('pos');

        return redirect()->route('pos.orders')->with('success', __('pos.order_saved'));
    }

    /**
     * Adds the working order's items to an existing order without replacing its current items.
     */
    private function appendItems(Order $order, iterable $cartItems): void
    {
        foreach ($cartItems as $cartItem) {
            $orderMenu = $order->menus()->create([
                'menu_id' => $cartItem->id,
                'name' => $cartItem->name,
                'quantity' => $cartItem->qty,
                'price' => $cartItem->price,
                'subtotal' => $cartItem->subtotal,
                'comment' => $cartItem->comment,
                'option_values' => $cartItem->options,
            ]);

            foreach ($cartItem->options ?? [] as $menuOption) {
                foreach ($menuOption->values as $value) {
                    $freeQty = $value->free_qty ?? 0;
                    $order->menu_options()->create([
                        'order_menu_id' => $orderMenu->getKey(),
                        'menu_option_id' => $menuOption->id,
                        'menu_option_value_id' => $value->id,
                        'order_option_name' => $value->name,
                        'order_option_price' => max(0, $value->qty - $freeQty) > 0 ? $value->price : 0,
                        'quantity' => $value->qty,
                        'free_qty' => $freeQty,
                    ]);
                }
            }
        }

        $order->calculateTotals();
    }

    /**
     * Removes one item, with its options, from an open order.
     */
    public function removeItem(Request $request, int $order, int $orderMenu): RedirectResponse
    {
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        $newVersion = null;
        DB::transaction(function () use ($order, $orderMenu, $data, &$newVersion): void {
            $pos = DB::table('cafenapele_pos_orders')->where('order_id', $order)->lockForUpdate()->first();
            $orderModel = Order::whereKey($order)->lockForUpdate()->firstOrFail();
            abort_unless($pos && (int) $orderModel->location_id === (int) Location::getId(), 404);
            if (!$this->canManageOrder($pos->staff_id)) {
                throw ValidationException::withMessages(['version' => __('pos.not_order_owner_change')]);
            }
            if ($orderModel->processed) {
                throw ValidationException::withMessages(['version' => __('pos.paid_order_not_changeable')]);
            }
            if ((int) $pos->version !== (int) $data['version']) {
                throw ValidationException::withMessages(['version' => __('pos.order_changed_reload_items')]);
            }
            $item = $orderModel->menus()->whereKey($orderMenu)->firstOrFail();
            $orderModel->menu_options()->where('order_menu_id', $item->getKey())->delete();
            $item->delete();
            $orderModel->calculateTotals();

            $newVersion = $pos->version + 1;
            DB::table('cafenapele_pos_orders')->where('order_id', $order)->update([
                'version' => $newVersion,
                'updated_at' => now(),
            ]);
        }, 3);

        if ((int) $request->session()->get('pos.order_id', 0) === $order) {
            $request->session()->put('pos.version', $newVersion);
        }

        return redirect(restaurant_url('local/menus'))->with('success', __('pos.item_removed'));
    }

    /**
     * @return Collection<int, object>
     */
    public static function orderItems(int $orderId): Collection
    {
        return DB::table('order_menus')->where('order_id', $orderId)
            ->orderBy('order_menu_id')->get();
    }

    public function paid(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', Rule::in(self::PAYMENT_METHODS)],
            'waive_service_charge' => ['nullable', 'boolean'],
            'amount_tendered' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'amount_tendered.required' => __('pos.amount_required'),
        ]);
        DB::transaction(function () use ($order, $data): void {
            $pos = DB::table('cafenapele_pos_orders')->where('order_id', $order)->lockForUpdate()->first();
            $orderModel = PosOrder::whereKey($order)->lockForUpdate()->firstOrFail();
            abort_unless($pos && (int) $orderModel->location_id === (int) Location::getId(), 404);
            if (!$this->canPayOrder($pos->staff_id)) {
                throw ValidationException::withMessages(['version' => __('pos.not_order_owner_paid')]);
            }
            if ($orderModel->processed) {
                return;
            }
            if ((int) $pos->version !== (int) $data['version']) {
                throw ValidationException::withMessages(['version' => __('pos.order_changed_reload_list')]);
            }

            $amounts = $this->paymentAmounts($orderModel, (bool) ($data['waive_service_charge'] ?? false), $data['amount_tendered'] ?? null);
            $this->lockAndValidateStock($orderModel);
            $orderModel->markAsPaymentProcessed();
            DB::table('cafenapele_pos_orders')->where('order_id', $order)->update([
                'payment_method' => $data['payment_method'],
                'service_charge' => $amounts['service'],
                'service_charge_waived' => $amounts['waived'],
                'amount_tendered' => $amounts['tendered'],
                'tip_amount' => $amounts['tip'],
                'payment_notes' => $data['notes'] ?? null,
                'version' => $pos->version + 1,
                'updated_at' => now(),
            ]);
        }, 3);

        return redirect()->route('pos.orders')->with('success', __('pos.order_marked_paid'));
    }

    /**
     * The service charge is 10% of the order total unless waived. Any tendered amount above the
     * amount due is kept as a tip.
     *
     * @return array{service: float, waived: bool, tendered: float, tip: float}
     */
    private function paymentAmounts(Order $order, bool $waived, mixed $tendered): array
    {
        $base = round((float) $order->order_total, 2);
        $service = $waived ? 0.0 : round($base * $this->serviceChargeRate(), 2);
        $due = round($base + $service, 2);
        $received = round((float) $tendered, 2);
        if ($received < $due) {
            throw ValidationException::withMessages(['version' => __('pos.amount_below_due', ['amount' => currency_format($due)])]);
        }

        return ['service' => $service, 'waived' => $waived, 'tendered' => $received, 'tip' => round($received - $due, 2)];
    }

    private function lockAndValidateStock(Order $order): void
    {
        $items = $order->getOrderMenus();
        $options = $order->menu_options;
        $menus = Menu::whereIn('menu_id', $items->pluck('menu_id')->unique())
            ->orderBy('menu_id')->lockForUpdate()->get()->keyBy('menu_id');
        $optionLinks = MenuItemOptionValue::whereIn('menu_option_value_id', $options->pluck('menu_option_value_id')->unique())
            ->orderBy('menu_option_value_id')->lockForUpdate()->get()->keyBy('menu_option_value_id');
        $optionValues = MenuOptionValue::whereIn('option_value_id', $optionLinks->pluck('option_value_id')->unique())
            ->orderBy('option_value_id')->lockForUpdate()->get()->keyBy('option_value_id');

        $quantities = [];
        foreach ($items as $item) {
            $menu = $menus->get($item->menu_id);
            if (!$menu) {
                throw ValidationException::withMessages(['version' => __('pos.ordered_item_missing')]);
            }
            $stock = PosStock::lock($menu, $order->location_id);
            $quantities[$stock->id] = ($quantities[$stock->id] ?? 0) + $item->quantity;
        }
        $itemsById = $items->keyBy('order_menu_id');
        foreach ($options as $option) {
            $item = $itemsById->get($option->order_menu_id);
            if (!$item) {
                throw ValidationException::withMessages(['version' => __('pos.ordered_option_no_item')]);
            }
            $link = $optionLinks->get($option->menu_option_value_id);
            $value = $link ? $optionValues->get($link->option_value_id) : null;
            if (!$value) {
                throw ValidationException::withMessages(['version' => __('pos.ordered_option_missing')]);
            }
            $stock = PosStock::lock($value, $order->location_id);
            $quantities[$stock->id] = ($quantities[$stock->id] ?? 0) + $option->quantity * $item->quantity;
        }
        $stocks = Stock::whereIn('id', array_keys($quantities))->orderBy('id')->lockForUpdate()->get();
        foreach ($stocks as $stock) {
            if (!$stock->checkStock($quantities[$stock->id])) {
                throw ValidationException::withMessages(['version' => __('pos.insufficient_stock')]);
            }
        }
    }
}
