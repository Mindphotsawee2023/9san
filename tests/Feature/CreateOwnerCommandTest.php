<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateOwnerCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_an_owner_on_a_fresh_server(): void
    {
        $this->artisan('moments:owner', ['username' => 'garden'])
            ->expectsQuestion('ชื่อที่แสดง', 'คุณแพนนี')
            ->expectsQuestion('รหัสผ่าน (อย่างน้อย 8 ตัว มีตัวอักษรและตัวเลข)', 'Garden2026')
            ->expectsQuestion('พิมพ์รหัสผ่านอีกครั้ง', 'Garden2026')
            ->assertSuccessful();

        $user = User::where('username', 'garden')->firstOrFail();
        $this->assertTrue($user->isOwner());
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('Garden2026', $user->password));
    }

    public function test_resets_an_existing_account_and_refuses_weak_passwords(): void
    {
        $staff = User::factory()->create(['username' => 'admin', 'role' => User::ROLE_STAFF, 'is_active' => false]);

        $this->artisan('moments:owner', ['username' => 'admin'])
            ->expectsQuestion('รหัสผ่าน (อย่างน้อย 8 ตัว มีตัวอักษรและตัวเลข)', '1234')
            ->expectsQuestion('พิมพ์รหัสผ่านอีกครั้ง', '1234')
            ->assertFailed();

        $this->artisan('moments:owner', ['username' => 'admin'])
            ->expectsQuestion('รหัสผ่าน (อย่างน้อย 8 ตัว มีตัวอักษรและตัวเลข)', 'newpass99')
            ->expectsQuestion('พิมพ์รหัสผ่านอีกครั้ง', 'newpass99')
            ->assertSuccessful();

        $staff->refresh();
        $this->assertTrue($staff->isOwner());
        $this->assertTrue($staff->is_active);
    }
}
