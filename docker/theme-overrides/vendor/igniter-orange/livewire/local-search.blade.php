@if(controller()->getPage()?->getId() === 'home')
    <div>
        <a class="btn w-100 btn-primary btn-lg" href="{{ restaurant_url('local/menus') }}">
            {{ __('pos.view_menu') }}
        </a>
        <a class="btn w-100 btn-outline-secondary btn-lg mt-2" href="{{ route('pos.orders') }}">
            {{ __('pos.view_orders') }}
        </a>
    </div>
@else
    @include('cafenapele.original-local-search')
@endif
