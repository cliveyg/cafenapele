<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('pos.orders') }}</title>
    <style>
        body { font: 16px system-ui, sans-serif; max-width: 56rem; margin: auto; padding: 1rem; color: #202124; }
        a, button { font: inherit; }
        button, .button { display: inline-block; padding: .7rem 1rem; border: 1px solid #444; border-radius: .4rem; background: white; color: #111; text-decoration: none; cursor: pointer; }
        .primary { background: #d83a00; color: white; border-color: #d83a00; }
        .order { border: 1px solid #ddd; border-radius: .5rem; padding: 1rem; margin: 1rem 0; }
        .actions { display: flex; flex-wrap: wrap; gap: .5rem; }
        .payment { display: grid; gap: .4rem; max-width: 22rem; }
        .error { color: #a00000; }
        .success { color: #166534; }
    </style>
</head>
<body>
    <h1>{{ __('pos.orders') }}</h1>
    @if(session('success')) <p class="success">{{ session('success') }}</p> @endif
    @if(session('error')) <p class="error">{{ session('error') }}</p> @endif
    @if($errors->any()) <p class="error">{{ $errors->first() }}</p> @endif
    <a class="button" href="{{ restaurant_url('local/menus') }}">{{ __('pos.menu') }}</a>
    <form method="post" action="{{ route('pos.new') }}" style="display:inline" onsubmit="return confirm('{{ __('pos.confirm_new_order') }}')">
        @csrf
        <button class="primary" type="submit">{{ __('pos.new_order') }}</button>
    </form>
    @forelse($orders as $order)
        <article class="order">
            <h2>#{{ $order->order_id }} &middot; {{ $order->first_name }}</h2>
            <p><a href="{{ route('pos.orders.show', $order->order_id) }}">{{ __('pos.view_items') }}</a></p>
            <p>{{ __('pos.table') }}: {{ $order->dining_table_id ? ($order->table_name ?? __('pos.removed_table')) : __('pos.none') }}</p>
            <p>{{ currency_format($order->order_total) }} &middot; {{ $order->processed ? __('pos.paid') : __('pos.unpaid') }}</p>
            <p>{{ __('pos.opened_by', ['name' => $order->staff_name ?? __('pos.unknown')]) }}</p>
            @if($order->processed && $order->payment_method)
                <p>{{ __('pos.payment_method') }}: {{ __('pos.payment_'.$order->payment_method) }} &middot; {{ __('pos.service_charge') }}: {{ currency_format($order->service_charge) }} &middot; {{ __('pos.tip') }}: {{ currency_format($order->tip_amount) }}</p>
            @endif
            @if(!$order->processed && ($order->can_manage || $order->can_pay))
                <div class="actions">
                    @if($order->can_manage)
                        <form method="post" action="{{ route('pos.edit', $order->order_id) }}">
                            @csrf
                            <button type="submit">{{ __('pos.edit_order') }}</button>
                        </form>
                    @endif
                    @if($order->can_pay)
                        <form method="post" action="{{ route('pos.paid', $order->order_id) }}" class="payment" onsubmit="return confirm('{{ __('pos.confirm_mark_paid') }}')">
                            @csrf
                            <input type="hidden" name="version" value="{{ $order->version }}">
                            <label>{{ __('pos.payment_method') }}
                                <select name="payment_method" required>
                                    @foreach($paymentMethods as $method)
                                        <option value="{{ $method }}">{{ __('pos.payment_'.$method) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label><input type="checkbox" name="waive_service_charge" value="1"> {{ __('pos.waive_service_charge') }}</label>
                            <label>{{ __('pos.amount_received') }}
                                <input type="number" name="amount_tendered" min="0" step="0.01">
                            </label>
                            <small>{{ __('pos.payment_hint') }}</small>
                            <button class="primary" type="submit">{{ __('pos.mark_paid') }}</button>
                        </form>
                    @endif
                </div>
            @endif
        </article>
    @empty
        <p>{{ __('pos.no_orders_yet') }}</p>
    @endforelse
</body>
</html>
