<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('pos.order_title', ['id' => $order->order_id]) }}</title>
    <style>
        body { font: 16px system-ui, sans-serif; max-width: 56rem; margin: auto; padding: 1rem; color: #202124; }
        a, button { font: inherit; }
        .button { display: inline-block; padding: .7rem 1rem; border: 1px solid #444; border-radius: .4rem; background: white; color: #111; text-decoration: none; }
        .primary { background: #d83a00; color: white; border-color: #d83a00; }
        table { width: 100%; border-collapse: collapse; margin: 1rem 0; }
        .bill table { table-layout: fixed; }
        .bill th:last-child, .bill td:last-child { width: 10rem; }
        .bill td.amount input[type=number] { width: 7rem; }
        th, td { text-align: left; padding: .5rem; border-bottom: 1px solid #ddd; }
        td.num, th.num { text-align: right; }
        .actions { display: flex; flex-wrap: wrap; gap: .5rem; }
    </style>
</head>
<body>
    <h1>{{ __('pos.order_heading', ['id' => $order->order_id, 'name' => $order->first_name]) }}</h1>
    <p>{{ $tableName ?? __('pos.none') }}</p>
    <p>{{ __('pos.status') }}: {{ $order->processed ? __('pos.paid') : __('pos.unpaid') }}</p>

    @include('pos.bill', ['items' => $items, 'bill' => $bill, 'order' => $order, 'waivable' => false])

    <div class="actions">
        <a class="button" href="{{ restaurant_url('local/menus') }}">{{ __('pos.menu') }}</a>
        <a class="button" href="{{ route('pos.orders') }}">{{ __('pos.all_orders') }}</a>
    </div>
</body>
</html>
