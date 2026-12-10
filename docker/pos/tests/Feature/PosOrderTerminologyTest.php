<?php

namespace Tests\Feature;

use Tests\TestCase;

class PosOrderTerminologyTest extends TestCase
{
    private const CART_WORDS = '/\b(cart|carts|basket|baskets|carrinho|carrinhos)\b/iu';

    protected function tearDown(): void
    {
        app()->setLocale('en');

        parent::tearDown();
    }

    public function test_english_front_end_uses_order_wording(): void
    {
        app()->setLocale('en');

        $this->assertSame('Order', __('igniter.cart::default.text_basket'));
        $this->assertSame('Order', __('igniter.orange::default.cart_title'));
        $this->assertSame('View Order', __('igniter.orange::default.button_view_cart'));
        $this->assertSame('Item not found in the order', __('igniter.cart::default.alert_no_menu_item_found'));
    }

    public function test_brazilian_portuguese_front_end_uses_pedido_wording(): void
    {
        app()->setLocale('pt_BR');

        $this->assertSame('Ver Cardápio', __('pos.view_menu'));
        $this->assertSame('Ver Pedidos', __('pos.view_orders'));
        $this->assertSame('Pedido', __('igniter.cart::default.text_basket'));
        $this->assertSame('Pedido', __('igniter.orange::default.cart_title'));
        $this->assertSame('Ver Pedido', __('igniter.orange::default.button_view_cart'));
        $this->assertSame('Este pedido não está mais atual. Recarregue a página.', __('pos.stale_cart_reload_page'));
    }

    public function test_no_translation_file_refers_to_a_cart_or_basket(): void
    {
        $files = array_merge(
            glob(lang_path('vendor/*/en/*.php')) ?: [],
            glob(lang_path('vendor/*/pt_BR/*.php')) ?: [],
            [lang_path('en/pos.php'), lang_path('pt_BR/pos.php')],
        );

        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            foreach ($this->flatten(require $file) as $key => $value) {
                $this->assertDoesNotMatchRegularExpression(
                    self::CART_WORDS,
                    $value,
                    sprintf('%s [%s] still refers to a cart or basket.', basename(dirname($file)).'/'.basename($file), $key),
                );
            }
        }
    }

    private function flatten(array $lines, string $prefix = ''): array
    {
        $output = [];

        foreach ($lines as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;

            is_array($value)
                ? $output += $this->flatten($value, $path)
                : $output[$path] = (string) $value;
        }

        return $output;
    }
}
