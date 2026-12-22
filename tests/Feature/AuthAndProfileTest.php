<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    use RefreshDatabase;

    private function registerPayload(array $over = []): array
    {
        return $over + [
            'name' => 'Budi', 'email' => 'budi@test.local', 'phone' => '081234567890',
            'address' => 'Jl. Mawar 1', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ];
    }

    public function test_guest_can_open_public_pages(): void
    {
        $this->makeProduct(['name' => 'Taro Enak']);
        $this->get('/')->assertOk();
        $this->get('/menu')->assertOk()->assertSee('Taro Enak');
        $this->get('/menu?q=taro')->assertSee('Taro Enak');
        $this->get('/menu?q=zzz')->assertSee('Produk tidak ditemukan');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_registration_requires_valid_otp_before_account_is_created(): void
    {
        $this->post('/register', $this->registerPayload())->assertRedirect('/register/otp');
        $this->assertDatabaseMissing('users', ['email' => 'budi@test.local']);

        $this->post('/register/otp', ['otp' => '000000'])->assertSessionHasErrors('otp');
        $this->assertDatabaseMissing('users', ['email' => 'budi@test.local']);

        $code = session('register_otp.plain');
        $this->post('/register/otp', ['otp' => $code])->assertRedirect('/register/berhasil');
        $this->assertDatabaseHas('users', ['email' => 'budi@test.local', 'role' => 'customer', 'phone' => '081234567890']);
    }

    public function test_expired_otp_is_rejected_and_can_be_resent(): void
    {
        $this->post('/register', $this->registerPayload());
        $old = session('register_otp.plain');
        $this->travel(6)->minutes();
        $this->post('/register/otp', ['otp' => $old])->assertSessionHasErrors('otp');

        $this->post('/register/otp/resend')->assertRedirect('/register/otp');
        $new = session('register_otp.plain');
        $this->post('/register/otp', ['otp' => $new])->assertRedirect('/register/berhasil');
    }

    public function test_duplicate_email_or_phone_and_bad_format_are_rejected(): void
    {
        User::factory()->create(['email' => 'budi@test.local', 'phone' => '081234567890']);
        $this->post('/register', $this->registerPayload())->assertSessionHasErrors(['email', 'phone']);
        $this->post('/register', $this->registerPayload(['email' => 'x@test.local', 'phone' => '123']))->assertSessionHasErrors('phone');
        $this->post('/register', $this->registerPayload(['email' => 'y@test.local', 'phone' => '081111111111', 'password_confirmation' => 'beda']))->assertSessionHasErrors('password');
    }

    public function test_phone_with_62_prefix_is_normalized(): void
    {
        $this->post('/register', $this->registerPayload(['phone' => '+62 812-3456-7890']));
        $this->post('/register/otp', ['otp' => session('register_otp.plain')]);
        $this->assertDatabaseHas('users', ['phone' => '081234567890']);
    }

    public function test_login_by_email_or_phone_and_role_redirects(): void
    {
        $c = $this->makeUser('customer', ['password' => 'secret123']);
        $this->post('/login', ['login' => $c->email, 'password' => 'secret123'])->assertRedirect('/');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', ['login' => $c->phone, 'password' => 'secret123'])->assertRedirect('/');
        auth()->logout();

        foreach (['admin', 'kasir', 'owner'] as $role) {
            $s = $this->makeUser($role, ['password' => 'secret123']);
            $this->post('/login', ['login' => $s->email, 'password' => 'secret123'])->assertRedirect('/panel');
            $this->post('/logout');
        }
    }

    public function test_wrong_password_and_missing_fields_fail(): void
    {
        $c = $this->makeUser('customer', ['password' => 'secret123']);
        $this->post('/login', ['login' => $c->email, 'password' => 'salah'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => '', 'password' => ''])->assertSessionHasErrors(['login', 'password']);
        $this->assertGuest();
    }

    public function test_profile_update_validates_and_hashes_password(): void
    {
        $a = $this->makeUser('customer');
        $b = $this->makeUser('customer');
        $this->actingAs($a)->get('/profil')->assertOk();

        $this->actingAs($a)->put('/profil', ['name' => 'Baru', 'email' => $b->email, 'phone' => $a->phone, 'address' => 'x'])
            ->assertSessionHasErrors('email');

        $this->actingAs($a)->put('/profil', ['name' => 'Baru', 'email' => $a->email, 'phone' => '081999999999', 'address' => 'Alamat Baru', 'password' => 'passbaru123', 'password_confirmation' => 'passbaru123'])
            ->assertSessionHas('status');
        $a->refresh();
        $this->assertSame('Baru', $a->name);
        $this->assertTrue(\Hash::check('passbaru123', $a->password));
    }

    public function test_role_access_matrix(): void
    {
        $customer = $this->makeUser('customer');
        $kasir = $this->makeUser('kasir');
        $owner = $this->makeUser('owner');
        $admin = $this->makeUser('admin');

        $this->get('/keranjang')->assertRedirect('/login');
        $this->get('/panel')->assertRedirect('/login');

        $this->actingAs($customer)->get('/panel')->assertForbidden();
        $this->actingAs($kasir)->get('/keranjang')->assertForbidden();

        $this->actingAs($kasir)->get('/panel/kasir')->assertOk();
        $this->actingAs($kasir)->get('/panel/produk')->assertForbidden();
        $this->actingAs($kasir)->get('/panel/laporan')->assertForbidden();

        $this->actingAs($owner)->get('/panel/laporan')->assertOk();
        $this->actingAs($owner)->get('/panel/grafik')->assertOk();
        $this->actingAs($owner)->get('/panel/kasir')->assertForbidden();
        $this->actingAs($owner)->get('/panel/produk')->assertForbidden();

        foreach (['/panel/produk', '/panel/kategori', '/panel/promo', '/panel/pesanan', '/panel/laporan', '/panel/grafik', '/panel/kasir', '/panel'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
