<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordLinkNotification;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_screens_render_without_otp_or_school_fields(): void
    {
        $login = $this->get('/login');
        $login->assertOk()
            ->assertSee('Masuk ke KasKelas')
            ->assertSee('+62')
            ->assertDontSee('OTP')
            ->assertDontSee('Sekolah');

        $register = $this->get('/register');
        $register->assertOk()
            ->assertSee('Buat Akun Baru')
            ->assertSee('Nama Lengkap')
            ->assertSee('Email')
            ->assertSee('Konfirmasi Password')
            ->assertDontSee('OTP')
            ->assertDontSee('Sekolah');
    }

    public function test_user_can_register_with_normalized_e164_phone_and_is_redirected_to_home(): void
    {
        $response = $this->post('/register', [
            'form_mode' => 'register',
            'name' => 'Alya Putri',
            'email' => 'alya@kaskelas.test',
            'country_iso' => 'ID',
            'country_code' => '+62',
            'phone' => '0812-3456-7890',
            'password' => 'KasKelas2026',
            'password_confirmation' => 'KasKelas2026',
        ]);

        $response->assertRedirect('/home');
        $this->assertAuthenticated();

        $user = User::where('email', 'alya@kaskelas.test')->firstOrFail();
        $this->assertSame('+6281234567890', $user->phone_e164);
        $this->assertSame('ID', $user->country_iso);
        $this->assertSame('+62', $user->country_dial_code);
        $this->assertNotSame('KasKelas2026', $user->password);
        $this->assertTrue(Hash::check('KasKelas2026', $user->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
    }

    public function test_duplicate_phone_registration_is_rejected_with_exact_message(): void
    {
        User::factory()->create([
            'phone_e164' => '+6281234567890',
        ]);

        $response = $this->from('/register')->post('/register', [
            'form_mode' => 'register',
            'name' => 'Budi Santoso',
            'email' => 'budi@kaskelas.test',
            'country_iso' => 'ID',
            'country_code' => '+62',
            'phone' => '812 3456 7890',
            'password' => 'KasKelas2026',
            'password_confirmation' => 'KasKelas2026',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors([
            'phone_e164' => 'Nomor HP ini sudah terdaftar. Silakan masuk menggunakan akun Anda.',
        ]);
        $this->assertGuest();
    }

    public function test_database_enforces_unique_constraint_on_phone_e164(): void
    {
        User::factory()->create([
            'phone_e164' => '+6281234567890',
        ]);

        $this->expectException(QueryException::class);

        User::create([
            'name' => 'Duplikat Langsung',
            'email' => 'dup@kaskelas.test',
            'country_iso' => 'ID',
            'country_dial_code' => '+62',
            'phone_e164' => '+6281234567890',
            'password' => 'KasKelas2026',
        ]);
    }

    public function test_international_phone_numbers_of_varying_lengths_can_register_and_login(): void
    {
        $this->post('/register', [
            'form_mode' => 'register',
            'name' => 'Wei Ling',
            'email' => 'weiling@kaskelas.test',
            'country_iso' => 'SG',
            'country_code' => '+65',
            'phone' => '8123 4567',
            'password' => 'Singapore2026',
            'password_confirmation' => 'Singapore2026',
        ])->assertRedirect('/home');

        $this->assertDatabaseHas('users', [
            'email' => 'weiling@kaskelas.test',
            'country_iso' => 'SG',
            'country_dial_code' => '+65',
            'phone_e164' => '+6581234567',
        ]);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', [
            'form_mode' => 'login',
            'country_iso' => 'SG',
            'country_code' => '+65',
            'phone' => '8123-4567',
            'password' => 'Singapore2026',
        ])->assertRedirect('/home');

        $this->assertAuthenticated();
    }

    public function test_invalid_login_shows_generic_error_without_enumerating_phone_numbers(): void
    {
        User::factory()->create([
            'phone_e164' => '+6281111222333',
            'password' => 'Rahasia123',
        ]);

        $existingWrongPass = $this->from('/login')->post('/login', [
            'country_iso' => 'ID',
            'country_code' => '+62',
            'phone' => '081111222333',
            'password' => 'SalahBanget123',
        ]);

        $nonExistentPhone = $this->from('/login')->post('/login', [
            'country_iso' => 'ID',
            'country_code' => '+62',
            'phone' => '089999888777',
            'password' => 'SalahBanget123',
        ]);

        $existingWrongPass->assertSessionHasErrors([
            'phone' => 'Nomor HP atau password tidak valid.',
        ]);
        $nonExistentPhone->assertSessionHasErrors([
            'phone' => 'Nomor HP atau password tidak valid.',
        ]);
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_repeated_failed_attempts(): void
    {
        User::factory()->create([
            'phone_e164' => '+6281299990000',
            'password' => 'Benar1234',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'country_iso' => 'ID',
                'country_code' => '+62',
                'phone' => '081299990000',
                'password' => 'Salah1234',
            ]);
        }

        $throttled = $this->from('/login')->post('/login', [
            'country_iso' => 'ID',
            'country_code' => '+62',
            'phone' => '081299990000',
            'password' => 'Benar1234',
        ]);

        $throttled->assertRedirect('/login');
        $throttled->assertSessionHasErrors('phone');
        $this->assertStringContainsString('Terlalu banyak percobaan masuk', session('errors')->first('phone'));
        $this->assertGuest();
    }

    public function test_password_reset_uses_email_link_and_resets_password(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'reset@kaskelas.test',
            'phone_e164' => '+6281300001111',
            'password' => 'Lama12345',
        ]);

        $this->post('/forgot-password', [
            'email' => 'reset@kaskelas.test',
        ])->assertSessionHas('status');

        $sentToken = null;
        Notification::assertSentTo($user, ResetPasswordLinkNotification::class, function ($notification) use (&$sentToken) {
            $sentToken = $notification->token;
            return true;
        });

        $this->assertNotNull($sentToken);

        $this->get('/reset-password/' . $sentToken . '?email=reset@kaskelas.test')
            ->assertOk()
            ->assertSee('Atur Ulang Password');

        $this->post('/reset-password', [
            'token' => $sentToken,
            'email' => 'reset@kaskelas.test',
            'password' => 'Baru202678',
            'password_confirmation' => 'Baru202678',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('Baru202678', $user->fresh()->password));
    }

    public function test_changing_phone_number_requires_current_password_and_uniqueness(): void
    {
        $other = User::factory()->create([
            'phone_e164' => '+6285511112222',
        ]);

        $user = User::factory()->create([
            'phone_e164' => '+6281211112222',
            'password' => 'SandiSaatIni1',
        ]);

        // Wrong current password rejected
        $this->actingAs($user)
            ->from('/account/phone')
            ->put('/account/phone', [
                'country_iso' => 'ID',
                'country_code' => '+62',
                'phone' => '081999888777',
                'current_password' => 'PasswordSalah',
            ])
            ->assertRedirect('/account/phone')
            ->assertSessionHasErrors('current_password');

        $this->assertSame('+6281211112222', $user->fresh()->phone_e164);

        // Duplicate phone belonging to another user rejected
        $this->actingAs($user)
            ->from('/account/phone')
            ->put('/account/phone', [
                'country_iso' => 'ID',
                'country_code' => '+62',
                'phone' => '085511112222',
                'current_password' => 'SandiSaatIni1',
            ])
            ->assertRedirect('/account/phone')
            ->assertSessionHasErrors('phone_e164');

        // Valid current password + unique new number succeeds
        $this->actingAs($user)
            ->from('/account/phone')
            ->put('/account/phone', [
                'country_iso' => 'MY',
                'country_code' => '+60',
                'phone' => '012-345 6789',
                'current_password' => 'SandiSaatIni1',
            ])
            ->assertRedirect('/account/phone')
            ->assertSessionHas('status');

        $fresh = $user->fresh();
        $this->assertSame('+60123456789', $fresh->phone_e164);
        $this->assertSame('MY', $fresh->country_iso);
        $this->assertSame('+60', $fresh->country_dial_code);
        $this->assertNotSame($other->phone_e164, $fresh->phone_e164);
    }
}
