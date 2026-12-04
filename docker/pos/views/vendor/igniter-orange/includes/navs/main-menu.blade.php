<div>
    <ul class="nav navbar-nav">
        @php
            $staffLoggedIn = \Igniter\User\Facades\AdminAuth::isLogged();
            $isReservationItem = fn ($item) => (bool) preg_match('/reserv|booking/i', ($item->code ?? '').' '.($item->url ?? ''));
            $menuItems = array_values(array_filter(array_map(function ($navItem) use ($isReservationItem) {
                if ($isReservationItem($navItem)) {
                    return null;
                }
                if ($navItem->items) {
                    $navItem = clone $navItem;
                    $navItem->items = array_values(array_filter($navItem->items, fn ($item) => ! $isReservationItem($item)));
                    if (! $navItem->items) {
                        return null;
                    }
                }

                return $navItem;
            }, $menuItems)));
        @endphp
        @foreach ($menuItems as $navItem)
            @continue($navItem->code === 'register')
            @continue(($staffLoggedIn || Auth::isLogged()) && $navItem->code === 'login')
            @continue(!Auth::isLogged() && in_array($navItem->code, ['account', 'recent-orders']))
            <li
                @class(['nav-item', 'dropdown' => $navItem->items])
            >
                <a
                    id="navbar-{{ $navItem->code }}"
                    @class(['nav-link fw-medium', 'dropdown-toggle' => $navItem->items, 'active fw-bold text-primary' => $navItem->isActive || $navItem->isChildActive])
                    href="{{ $navItem->items ? '#' : $navItem->url }}"
                    @if ($navItem->items) data-bs-toggle="dropdown" @endif
                    {!! $navItem->extraAttributes !!}
                >@lang($navItem->title) @if ($navItem->items) <span class="caret"></span> @endif</a>
                @if ($navItem->items)
                    <div
                        class="dropdown-menu px-2"
                        aria-labelledby="navbar-{{ $navItem->code }}"
                        role="menu"
                    >
                        @foreach ($navItem->items as $item)
                            <a
                                @class(['dropdown-item py-2 rounded', 'active' => $item->isActive])
                                href="{{ $item->url }}"
                                {!! $item->extraAttributes !!}
                            >@lang($item->title)</a>
                        @endforeach
                    </div>
                @endif
            </li>
        @endforeach
        @if ($staffLoggedIn)
            <li class="nav-item">
                <a id="navbar-admin" class="nav-link fw-medium" href="{{ admin_url() }}">{{ __('pos.admin') }}</a>
            </li>
            <li class="nav-item">
                <a id="navbar-logout" class="nav-link fw-medium" href="{{ admin_url('logout') }}">{{ __('pos.logout') }}</a>
            </li>
        @endif
    </ul>
</div>
