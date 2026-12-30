<?php

namespace Tests\Feature;

use App\Livewire\DesignFoundationShowcase;
use App\Support\CountryCodes;
use Livewire\Livewire;
use Tests\TestCase;

class DesignFoundationTest extends TestCase
{
    public function test_design_foundation_page_renders_successfully(): void
    {
        $response = $this->get('/design-system');

        $response->assertStatus(200);
        $response->assertSee('KasKelas');
        $response->assertSee('Chat');
        $response->assertSee('Keuangan');
        $response->assertSee('Transaksi');
        $response->assertSee('Anggota');
        $response->assertSee('Beranda');
        $response->assertSee('Notifikasi');
        $response->assertSee('Pengaturan');
        $response->assertSee('+62');
    }

    public function test_livewire_design_foundation_tabs_switch_cleanly(): void
    {
        Livewire::test(DesignFoundationShowcase::class)
            ->assertSet('groupTab', 'chat')
            ->call('setGroupTab', 'finance')
            ->assertSet('groupTab', 'finance')
            ->assertSee('Arus Kas Mingguan (IDR)')
            ->call('setGroupTab', 'transactions')
            ->assertSet('groupTab', 'transactions')
            ->assertSee('Iuran Kas Mingguan')
            ->call('setGroupTab', 'members')
            ->assertSet('groupTab', 'members')
            ->assertSee('Admin: 2');
    }

    public function test_theme_preference_endpoint_persists_valid_themes_and_rejects_invalid(): void
    {
        $this->postJson('/preferences/theme', ['theme' => 'light'])
            ->assertOk()
            ->assertJson(['theme' => 'light'])
            ->assertSessionHas('kaskelas_theme', 'light')
            ->assertCookie('kaskelas_theme', 'light');

        $this->postJson('/preferences/theme', ['theme' => 'dark'])
            ->assertOk()
            ->assertJson(['theme' => 'dark'])
            ->assertSessionHas('kaskelas_theme', 'dark');

        $this->postJson('/preferences/theme', ['theme' => 'system'])
            ->assertOk()
            ->assertJson(['theme' => 'system']);

        $this->postJson('/preferences/theme', ['theme' => 'neon'])
            ->assertStatus(422);
    }

    public function test_country_codes_helper_supports_international_codes_and_e164_normalization(): void
    {
        $countries = CountryCodes::all();
        $this->assertGreaterThanOrEqual(30, count($countries));
        $this->assertSame('ID', CountryCodes::findByIso('ID')['code']);
        $this->assertSame('+65', CountryCodes::findByIso('SG')['dial_code']);

        $this->assertSame('+6281234567890', CountryCodes::toE164('+62', '0812-3456-7890'));
        $this->assertSame('+6281234567890', CountryCodes::toE164('+62', '62 812 3456 7890'));
        $this->assertSame('+6581234567', CountryCodes::toE164('+65', '8123 4567'));
        $this->assertSame('+12015550123', CountryCodes::toE164('+1', '(201) 555-0123'));
    }
}
