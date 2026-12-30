<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_displays_grouped_categories_and_notification_disclaimer(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/settings');

        $response->assertOk()
            ->assertSee('Akun')
            ->assertSee('Preferensi')
            ->assertSee('Bahasa')
            ->assertSee('Tampilan')
            ->assertSee('Notifikasi & Pengingat')
            ->assertSee('Privasi & Keamanan')
            ->assertSee('Aksesibilitas')
            ->assertSee('Bantuan & Panduan')
            ->assertSee('Informasi')
            ->assertSee('Kas Kita')
            ->assertSee('1.0')
            ->assertDontSee('Pengaturan Grup')
            ->assertSee('form="settings-logout-form"', false)
            ->assertSee('Syarat & Ketentuan serta Kebijakan Privasi')
            ->assertSee('Keluar dari Akun')
            ->assertSee('belum aktif pada tahap MVP ini');

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_password_can_be_changed_after_current_password_and_confirmation_are_validated(): void
    {
        $user = User::factory()->create(['password' => 'Oldpass123']);

        $this->actingAs($user)
            ->put(route('settings.password.update'), [
                'current_password' => 'Oldpass123',
                'password' => 'Newpass456',
                'password_confirmation' => 'Newpass456',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('Newpass456', $user->fresh()->password));

        $this->actingAs($user)
            ->put(route('settings.password.update'), [
                'current_password' => 'Newpass456',
                'password' => 'Another789',
                'password_confirmation' => 'NotTheSame456',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('Newpass456', $user->fresh()->password));

        $this->actingAs($user)
            ->put(route('settings.password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'Another789',
                'password_confirmation' => 'Another789',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('Newpass456', $user->fresh()->password));
    }

    public function test_settings_preferences_save_and_apply_language_notifications_privacy_and_accessibility(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put('/settings/preferences', [
                'section' => 'language',
                'locale' => 'en',
            ])
            ->assertRedirect();

        $this->assertSame('en', $user->fresh()->locale);
        $this->actingAs($user)->get('/settings')->assertOk()->assertSee('Settings');

        $this->actingAs($user)
            ->put('/settings/preferences', [
                'section' => 'notifications',
                'group_messages' => '1',
                'invitations' => '1',
            ])
            ->assertRedirect();

        $this->assertTrue($user->fresh()->notificationSettings()['group_messages']);
        $this->assertFalse($user->fresh()->notificationSettings()['community_updates']);

        $this->actingAs($user)
            ->put('/settings/preferences', [
                'section' => 'accessibility',
                'text_scale' => 'large',
                'high_contrast' => '1',
                'reduce_motion' => '1',
            ])
            ->assertRedirect();

        $a11y = $user->fresh()->accessibilitySettings();
        $this->assertSame('large', $a11y['text_scale']);
        $this->assertTrue($a11y['high_contrast']);
        $this->assertTrue($a11y['reduce_motion']);
    }

    public function test_edit_profile_updates_name_email_and_private_avatar_with_group_scoped_access(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['name' => 'Nama Lama']);
        $groupMate = User::factory()->create();
        $stranger = User::factory()->create();

        $group = Group::create(['name' => 'Grup Bersama', 'created_by' => $user->id]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $user->id, 'role' => Group::ROLE_ADMIN, 'status' => 'active']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $groupMate->id, 'role' => Group::ROLE_MEMBER, 'status' => 'active']);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $avatar = UploadedFile::fake()->createWithContent('avatar.png', $pngBytes);

        $this->actingAs($user)
            ->put('/profile', [
                'name' => 'Nama Baru',
                'email' => 'baru@kaskelas.test',
                'avatar' => $avatar,
            ])
            ->assertRedirect('/profile');

        $fresh = $user->fresh();
        $this->assertSame('Nama Baru', $fresh->name);
        $this->assertSame('baru@kaskelas.test', $fresh->email);
        $this->assertNotNull($fresh->avatar_path);
        Storage::disk('local')->assertExists($fresh->avatar_path);

        // User and group mate can view avatar; non-group-mate gets 403
        $this->actingAs($user)->get(route('avatars.show', $fresh))->assertOk();
        $this->actingAs($groupMate)->get(route('avatars.show', $fresh))->assertOk();
        $this->actingAs($stranger)->get(route('avatars.show', $fresh))->assertForbidden();
    }

    public function test_logout_from_settings_invalidates_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->get(route('settings.index'))->assertRedirect(route('login'));
    }

    public function test_logout_via_json_invalidates_session_and_returns_login_redirect(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/logout')
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'redirect' => route('login'),
            ])
            ->assertSessionHas('status', __('kaskelas.flash.logged_out'));

        $this->assertGuest();
    }

    public function test_settings_logout_button_is_inside_alpine_scope(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('openLogoutModal()', false)
            ->assertSee('submitLogout($event)', false)
            ->assertSee('form="settings-logout-form"', false)
            ->assertDontSee('Anda perlu masuk kembali menggunakan nomor HP');
    }
}
