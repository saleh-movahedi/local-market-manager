<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class CustomerOrderTest extends DuskTestCase
{
    public function test_login_page_loads(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/admin/login')
                ->assertSee('ورود')
                ->assertSee('ایمیل')
                ->assertSee('رمز عبور')
                ->pause(1000);
        });
    }

    public function test_welcome_page_loads(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/')
                ->assertSee('Local Market Manager')
                ->pause(1000);
        });
    }

    public function test_admin_redirects_to_login(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/admin/customers')
                ->assertPathIs('/admin/login')
                ->pause(1000);
        });
    }
}