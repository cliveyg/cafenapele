<?php

namespace App\Providers;

use App\Http\Controllers\AdminLoginController;
use App\Http\Controllers\PosController;
use App\Http\Middleware\PosLocale;
use App\Http\Requests\PosSettingsRequest;
use App\Http\Requests\StaffRequest;
use App\Listeners\PosDashboardCards;
use App\Livewire\StaffLogin;
use Igniter\Cart\Http\Middleware\CartMiddleware;
use Igniter\Flame\Exception\ApplicationException;
use Igniter\Local\Http\Middleware\CheckLocation;
use Igniter\System\Models\Settings as SettingsModel;
use Igniter\User\Http\Controllers\Login;
use Igniter\User\Http\Requests\UserRequest;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Login::class, AdminLoginController::class);
        $this->app->bind(UserRequest::class, StaffRequest::class);
    }

    public function boot(): void
    {
        // Appended to the igniter group so the logged-in user's locale applies to front-end and admin pages too.
        // It runs after Flame's Localization middleware, which would otherwise reset the locale from the session/browser.
        Route::pushMiddlewareToGroup('igniter', PosLocale::class);

        Route::middleware(['web', 'igniter', CheckLocation::class, CartMiddleware::class])
            ->prefix('pos')
            ->name('pos.')
            ->group(function (): void {
                Route::get('/orders', [PosController::class, 'index'])->name('orders');
                Route::get('/orders/{order}', [PosController::class, 'show'])->name('orders.show');
                Route::post('/orders', [PosController::class, 'save'])->name('save');
                Route::post('/orders/{order}/edit', [PosController::class, 'edit'])->name('edit');
                Route::post('/orders/{order}/paid', [PosController::class, 'paid'])->name('paid');
                Route::post('/orders/{order}/items/{orderMenu}/remove', [PosController::class, 'removeItem'])->name('items.remove');
                Route::post('/new', [PosController::class, 'newOrder'])->name('new');
            });

        // Booted after the theme registers its components, so this replaces the customer login.
        $this->app->booted(function (): void {
            Livewire::component('igniter-orange::login', StaffLogin::class);
            (new PosDashboardCards)->registerCards();

            SettingsModel::registerCallback(fn(SettingsModel $settings) => $settings->registerSettingItems('core', [
                'pos_service_charge' => [
                    'label' => 'lang:pos.service_charge_setting_title',
                    'description' => 'lang:pos.service_charge_setting_description',
                    'icon' => 'fa fa-percent',
                    'priority' => 90,
                    'permissions' => ['Site.Settings'],
                    'request' => PosSettingsRequest::class,
                    'form' => [
                        'toolbar' => [
                            'buttons' => [
                                'save' => [
                                    'label' => 'lang:igniter::admin.button_save',
                                    'class' => 'btn btn-primary',
                                    'data-request' => 'onSave',
                                    'data-progress-indicator' => 'igniter::admin.text_saving',
                                ],
                            ],
                        ],
                        'fields' => [
                            'pos_service_charge' => [
                                'label' => 'lang:pos.service_charge_setting_label',
                                'type' => 'number',
                                'default' => 10,
                                'comment' => 'lang:pos.service_charge_setting_help',
                            ],
                        ],
                    ],
                ],
            ]));
        });


        Event::listen('igniter.orange.checkCheckoutSecurity', function (): void {
            throw new ApplicationException(lang('pos.checkout_disabled'));
        });
    }
}
