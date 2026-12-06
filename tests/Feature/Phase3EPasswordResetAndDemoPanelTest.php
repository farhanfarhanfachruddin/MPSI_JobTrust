<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class Phase3EPasswordResetAndDemoPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_hides_demo_accounts_panel_even_in_debug_and_shows_forgot_password_link(): void
    {
        config(['app.debug' => true]);

        $response = $this->get('/masuk');
        $response->assertStatus(200);
        $response->assertSee('/lupa-kata-sandi');
        $response->assertSee('Lupa kata sandi?');
        $response->assertDontSee('Daftar Akun Demo (Sementara untuk Uji Coba)');
        $response->assertDontSee('Mode Demo Lokal');
    }

    public function test_forgot_password_prevents_user_enumeration_and_blocks_inactive_accounts(): void
    {
        Notification::fake();

        $activeUser = User::factory()->create([
            'email' => 'pelamar.aktif@jobtrust.id',
            'password' => Hash::make('OldPassword123'),
            'role' => User::ROLE_PENCARI_KERJA,
            'aktif' => true,
        ]);

        $inactiveUser = User::factory()->create([
            'email' => 'pelamar.nonaktif@jobtrust.id',
            'password' => Hash::make('OldPassword123'),
            'role' => User::ROLE_PENCARI_KERJA,
            'aktif' => false,
        ]);

        $expectedMessage = 'Jika alamat email tersebut terdaftar dan aktif di JobTrust, kami telah mengirimkan tautan untuk mengatur ulang kata sandi Anda (berlaku 60 menit).';

        $this->get('/lupa-kata-sandi')->assertStatus(200)->assertSee('Lupa Kata Sandi');

        // 1. Email terdaftar dan aktif -> terbit token + kirim notifikasi + TIDAK bocorkan demo_reset_url di testing
        $resActive = $this->from('/lupa-kata-sandi')->post('/lupa-kata-sandi', [
            'email' => $activeUser->email,
        ]);
        $resActive->assertRedirect('/lupa-kata-sandi');
        $resActive->assertSessionHas('success', $expectedMessage);
        $resActive->assertSessionMissing('demo_reset_url');

        Notification::assertSentTo($activeUser, ResetPasswordNotification::class);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $activeUser->email]);

        // 2. Email fiktif -> pesan sukses generik IDENTIK, tanpa notifikasi/token
        $resFake = $this->from('/lupa-kata-sandi')->post('/lupa-kata-sandi', [
            'email' => 'tidak-terdaftar@example.com',
        ]);
        $resFake->assertRedirect('/lupa-kata-sandi');
        $resFake->assertSessionHas('success', $expectedMessage);
        Notification::assertNothingSentTo($inactiveUser);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'tidak-terdaftar@example.com']);

        // 3. Akun nonaktif (NFR-01) -> pesan generik IDENTIK, tapi token TIDAK dibuat & notifikasi TIDAK dikirim
        $resInactive = $this->from('/lupa-kata-sandi')->post('/lupa-kata-sandi', [
            'email' => $inactiveUser->email,
        ]);
        $resInactive->assertRedirect('/lupa-kata-sandi');
        $resInactive->assertSessionHas('success', $expectedMessage);
        Notification::assertNotSentTo($inactiveUser, ResetPasswordNotification::class);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $inactiveUser->email]);
    }

    public function test_forgot_password_rate_limiter_blocks_excessive_requests(): void
    {
        Notification::fake();

        $email = 'spam.target@jobtrust.id';
        RateLimiter::clear('password-reset|'.sha1($email.'|127.0.0.1'));

        for ($i = 0; $i < 5; $i++) {
            $this->from('/lupa-kata-sandi')
                ->post('/lupa-kata-sandi', ['email' => $email])
                ->assertSessionHas('success');
        }

        // Permintaan ke-6 dalam 1 menit wajib diblokir
        $blocked = $this->from('/lupa-kata-sandi')->post('/lupa-kata-sandi', [
            'email' => $email,
        ]);

        $blocked->assertRedirect('/lupa-kata-sandi');
        $blocked->assertSessionHasErrors('email');
    }

    public function test_complete_password_reset_flow_updates_password_rotates_token_logs_audit_and_enforces_single_use(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'reset.flow@jobtrust.id',
            'password' => Hash::make('PasswordLama123'),
            'remember_token' => 'old_remember_token_12345',
            'role' => User::ROLE_PENCARI_KERJA,
            'aktif' => true,
        ]);

        $this->post('/lupa-kata-sandi', ['email' => $user->email]);

        $capturedToken = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use (&$capturedToken): bool {
            $capturedToken = $notification->token;

            return strlen($capturedToken) === 64;
        });

        $this->assertNotNull($capturedToken);

        // Token disimpan dalam bentuk HASH di DB, bukan plaintext
        $tokenRow = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        $this->assertNotNull($tokenRow);
        $this->assertNotSame($capturedToken, $tokenRow->token);
        $this->assertTrue(Hash::check($capturedToken, $tokenRow->token));

        // Halaman form reset merender 200 OK
        $this->get("/reset-kata-sandi/{$capturedToken}?email=".urlencode($user->email))
            ->assertStatus(200)
            ->assertSee('Atur Ulang Kata Sandi');

        // Submit kata sandi baru yang kuat
        $resetResponse = $this->post('/reset-kata-sandi', [
            'token' => $capturedToken,
            'email' => $user->email,
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ]);

        $resetResponse->assertRedirect('/masuk');
        $resetResponse->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('PasswordBaru123', $user->password));
        $this->assertNotSame('old_remember_token_12345', $user->remember_token);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        $this->assertDatabaseHas('log_sistems', [
            'user_id' => $user->id,
            'aktor_modul' => 'Autentikasi',
            'aksi' => 'reset_password',
            'status_badge' => 'Password Diubah',
        ]);

        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $user->id,
            'judul' => 'Kata Sandi Berhasil Diatur Ulang',
            'tipe' => 'sistem',
        ]);

        // Token bersifat single-use -> percobaan ulang wajib ditolak
        $replayResponse = $this->from("/reset-kata-sandi/{$capturedToken}")->post('/reset-kata-sandi', [
            'token' => $capturedToken,
            'email' => $user->email,
            'password' => 'PasswordBaruLain123',
            'password_confirmation' => 'PasswordBaruLain123',
        ]);
        $replayResponse->assertSessionHasErrors('email');

        // Login menggunakan password baru berhasil masuk
        $this->post('/masuk', [
            'email' => $user->email,
            'password' => 'PasswordBaru123',
        ])->assertRedirect('/pelamar/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_reset_rejects_weak_password_and_expired_or_invalid_tokens(): void
    {
        $user = User::factory()->create([
            'email' => 'weak.expired@jobtrust.id',
            'password' => Hash::make('PasswordAwal123'),
            'role' => User::ROLE_PENCARI_KERJA,
            'aktif' => true,
        ]);

        $validToken = Password::broker()->createToken($user);

        // 1. Kata sandi lemah (hanya angka tanpa huruf besar & kecil) ditolak
        $weakResponse = $this->from("/reset-kata-sandi/{$validToken}")->post('/reset-kata-sandi', [
            'token' => $validToken,
            'email' => $user->email,
            'password' => '12345678',
            'password_confirmation' => '12345678',
        ]);
        $weakResponse->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('PasswordAwal123', $user->fresh()->password));

        // 2. Token salah ditolak
        $wrongTokenResponse = $this->from('/reset-kata-sandi/token-salah')->post('/reset-kata-sandi', [
            'token' => 'token-salah-sekali',
            'email' => $user->email,
            'password' => 'PasswordKuat99',
            'password_confirmation' => 'PasswordKuat99',
        ]);
        $wrongTokenResponse->assertSessionHasErrors('email');

        // 3. Token kedaluwarsa (> 60 menit) ditolak
        DB::table('password_reset_tokens')
            ->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(61)]);

        $expiredResponse = $this->from("/reset-kata-sandi/{$validToken}")->post('/reset-kata-sandi', [
            'token' => $validToken,
            'email' => $user->email,
            'password' => 'PasswordKuat99',
            'password_confirmation' => 'PasswordKuat99',
        ]);
        $expiredResponse->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('PasswordAwal123', $user->fresh()->password));
    }
}
