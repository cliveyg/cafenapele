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
        table { width: 100%; border-collapse: collapse; margin: .5rem 0; }
        th, td { text-align: left; padding: .4rem; border-bottom: 1px solid #ddd; }
        td.num, th.num { text-align: right; }
        .breakdown th { font-weight: normal; }
        .breakdown tr.total th, .breakdown tr.total td { font-weight: bold; }
        input, select, textarea { font: inherit; }
        input[type=number] { width: 9rem; text-align: right; padding: .3rem .4rem; border: 1px solid #bbb; border-radius: .3rem; }
        td.amount { white-space: nowrap; }
        td.amount span { margin-right: .3rem; }
        button.small { padding: .3rem .6rem; font-size: .9em; }
        summary { cursor: pointer; font-weight: bold; font-size: 1.1rem; }
        summary .paid-line { display: block; margin-top: .25rem; }
        .bill table { table-layout: fixed; }
        .bill th:last-child, .bill td:last-child { width: 10rem; }
        .bill td.amount input[type=number] { width: 7rem; }
        summary .paid-tick { display: inline-block; width: 1em; height: 1em; vertical-align: -.15em; margin-left: .3rem; }
        .breakdown tr.service th, .breakdown tr.service td { white-space: nowrap; }
        .opened { display: flex; flex-wrap: wrap; align-items: center; gap: .75rem; }
        .opened p { margin: 0; }
        .opened form { margin: 0; }
        button.icon { width: 1.8rem; height: 1.8rem; padding: 0; line-height: 1; margin-left: .4rem; vertical-align: middle; }
        details.order > summary + * { margin-top: .75rem; }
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
        @if($order->processed)
            <details class="order">
                <summary>
                    #{{ $order->order_id }} &middot; {{ $order->first_name }}
                    <span class="paid-line">{{ currency_format($order->bill['total']) }} &middot; {{ __('pos.paid') }}<svg class="paid-tick" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="#16a34a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>
                </summary>
        @else
            <article class="order">
                <h2>#{{ $order->order_id }} &middot; {{ $order->first_name }}</h2>
        @endif
            <p>{{ $order->dining_table_id ? ($order->table_name ?? __('pos.removed_table')) : __('pos.none') }} &middot; {{ $order->processed ? __('pos.paid') : __('pos.unpaid') }}</p>
            <div class="opened">
                <p>{{ __('pos.opened_by', ['name' => $order->staff_name ?? __('pos.unknown')]) }}</p>
                @if(!$order->processed && $order->can_manage)
                    <form method="post" action="{{ route('pos.edit', $order->order_id) }}">
                        @csrf
                        <button class="small" type="submit">{{ __('pos.edit_order') }}</button>
                    </form>
                @endif
            </div>
            @if($order->processed && $order->payment_method)
                <p>{{ __('pos.payment_method') }}: {{ __('pos.payment_'.$order->payment_method) }}</p>
                @if($order->payment_notes)
                    <p>{{ __('pos.notes') }}: {{ $order->payment_notes }}</p>
                @endif
            @endif
            @include('pos.bill', [
                'items' => $order->items,
                'bill' => $order->bill,
                'order' => $order,
                'waivable' => !$order->processed && $order->can_pay,
            ])
            @if(!$order->processed && $order->can_pay)
                <div class="actions">
                    <form id="pay-{{ $order->order_id }}" method="post" action="{{ route('pos.paid', $order->order_id) }}" class="payment" onsubmit="return confirm('{{ __('pos.confirm_mark_paid') }}')">
                        @csrf
                        <input type="hidden" name="version" value="{{ $order->version }}">
                        <label>{{ __('pos.payment_method') }}
                            <select name="payment_method" required>
                                @foreach($paymentMethods as $method)
                                    <option value="{{ $method }}">{{ __('pos.payment_'.$method) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>{{ __('pos.notes') }}
                            <textarea name="notes" rows="2" maxlength="1000"></textarea>
                        </label>
                        <button class="primary" type="submit">{{ __('pos.mark_paid') }}</button>
                    </form>
                </div>
            @endif
        @if($order->processed)
            </details>
        @else
            </article>
        @endif
    @empty
        <p>{{ __('pos.no_orders_yet') }}</p>
    @endforelse
    <script>
        document.querySelectorAll('[data-service-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                var card = button.closest('.order');
                var waiveInput = card.querySelector('[data-waive-input]');
                var service = card.querySelector('[data-service]');
                var total = card.querySelector('[data-bill-total]');
                var amount = card.querySelector('input[name="amount_tendered"]');
                var waived = waiveInput.value !== '1';
                waiveInput.value = waived ? '1' : '0';
                button.textContent = waived ? '+' : '\u2212';
                button.title = waived ? button.dataset.addTitle : button.dataset.removeTitle;
                button.setAttribute('aria-label', button.title);
                service.textContent = waived ? service.dataset.off : service.dataset.on;
                total.textContent = waived ? total.dataset.off : total.dataset.on;
                amount.min = waived ? amount.dataset.minOff : amount.dataset.minOn;
                if (parseFloat(amount.value) < parseFloat(amount.min)) amount.value = amount.min;
            });
        });
    </script>
</body>
</html>
