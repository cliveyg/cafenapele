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
        .breakdown tr:last-child th, .breakdown tr:last-child td { font-weight: bold; }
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
            <p>{{ __('pos.table') }}: {{ $order->dining_table_id ? ($order->table_name ?? __('pos.removed_table')) : __('pos.none') }} &middot; {{ $order->processed ? __('pos.paid') : __('pos.unpaid') }}</p>
            <p>{{ __('pos.opened_by', ['name' => $order->staff_name ?? __('pos.unknown')]) }}</p>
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
            @if(!$order->processed && ($order->can_manage || $order->can_pay))
                <div class="actions">
                    @if($order->can_manage)
                        <form method="post" action="{{ route('pos.edit', $order->order_id) }}">
                            @csrf
                            <button type="submit">{{ __('pos.edit_order') }}</button>
                        </form>
                    @endif
                    @if($order->can_pay)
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
                            <small>{{ __('pos.payment_hint') }}</small>
                            <label>{{ __('pos.notes') }}
                                <textarea name="notes" rows="2" maxlength="1000"></textarea>
                            </label>
                            <button class="primary" type="submit">{{ __('pos.mark_paid') }}</button>
                        </form>
                    @endif
                </div>
            @endif
        </article>
    @empty
        <p>{{ __('pos.no_orders_yet') }}</p>
    @endforelse
    <script>
        document.querySelectorAll('[data-service-toggle]').forEach(function (box) {
            box.addEventListener('change', function () {
                var article = box.closest('article');
                var service = article.querySelector('[data-service]');
                var total = article.querySelector('[data-bill-total]');
                var waived = box.checked;
                var amount = article.querySelector('input[name="amount_tendered"]');
                service.textContent = waived ? service.dataset.off : service.dataset.on;
                total.textContent = waived ? total.dataset.off : total.dataset.on;
                if (amount) {
                    amount.min = waived ? amount.dataset.minOff : amount.dataset.minOn;
                    if (parseFloat(amount.value) < parseFloat(amount.min)) amount.value = amount.min;
                }
            });
        });
    </script>
</body>
</html>
