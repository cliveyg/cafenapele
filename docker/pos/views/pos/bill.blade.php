<div class="bill">
    @if($items->isEmpty())
        <p>{{ __('pos.no_items_on_order_yet') }}</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>{{ __('pos.item') }}</th>
                    <th class="num">{{ __('pos.qty') }}</th>
                    <th class="num">{{ __('pos.subtotal') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    <tr>
                        <td>{{ $item->name }}</td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">{{ currency_format($item->subtotal) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="breakdown">
        <tbody>
            <tr>
                <th colspan="2">{{ __('pos.subtotal') }}</th>
                <td class="num">{{ currency_format($bill['base']) }}</td>
            </tr>
            <tr>
                <th colspan="2">
                    {{ __('pos.service_charge') }} ({{ (int) round($bill['rate'] * 100) }}%)
                    @if(!empty($waivable))
                        <label><input type="checkbox" form="pay-{{ $order->order_id }}" name="waive_service_charge" value="1" data-service-toggle> {{ __('pos.waive_service_charge') }}</label>
                    @endif
                </th>
                <td class="num" data-service
                    data-on="{{ currency_format($bill['service']) }}"
                    data-off="{{ currency_format(0) }}">{{ currency_format($bill['service']) }}</td>
            </tr>
            @if($order->processed && $bill['tip'] > 0)
                <tr>
                    <th colspan="2">{{ __('pos.tip') }}</th>
                    <td class="num">{{ currency_format($bill['tip']) }}</td>
                </tr>
            @endif
            <tr class="total">
                <th colspan="2">{{ __('pos.total') }}</th>
                <td class="num" data-bill-total
                    data-on="{{ currency_format($bill['total']) }}"
                    data-off="{{ currency_format($bill['base']) }}">{{ currency_format($bill['total']) }}</td>
            </tr>
            @if(!empty($waivable))
                <tr>
                    <th colspan="2">{{ __('pos.amount_received') }}</th>
                    <td class="num amount">
                        <span>{{ $bill['symbol'] }}</span>
                        <input type="number" form="pay-{{ $order->order_id }}" name="amount_tendered" required
                            min="{{ number_format($bill['total'], 2, '.', '') }}" step="0.01"
                            data-min-on="{{ number_format($bill['total'], 2, '.', '') }}"
                            data-min-off="{{ number_format($bill['base'], 2, '.', '') }}"
                            value="{{ number_format($bill['total'], 2, '.', '') }}">
                    </td>
                </tr>
            @elseif($order->processed && $bill['tendered'] !== null)
                <tr>
                    <th colspan="2">{{ __('pos.amount_received') }}</th>
                    <td class="num">{{ currency_format($bill['tendered']) }}</td>
                </tr>
            @endif
        </tbody>
    </table>
</div>
