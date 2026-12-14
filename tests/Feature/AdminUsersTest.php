<?php

namespace Tests\Feature;

use App\Filament\Pages\ChangePassword;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StarterDataSeeder::class);

        $this->owner = User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]);
        $this->staff = User::factory()->create(['username' => 'staff', 'role' => User::ROLE_STAFF, 'is_active' => true]);
    }

    public function test_only_the_owner_manages_users_but_everyone_can_change_their_password(): void
    {
        $this->actingAs($this->staff);
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/users/create')->assertForbidden();
        $this->get('/admin/password')->assertOk();

        $this->actingAs($this->owner);
        $this->get('/admin/users')->assertOk();
        $this->get('/admin/users/'.$this->staff->id.'/edit')->assertOk();
    }

    public function test_owner_adds_staff_with_chosen_abilities_and_no_email(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'น้องฝน',
                'username' => 'fon',
                'role' => User::ROLE_STAFF,
                'abilities' => ['requests.read'],
                'is_active' => true,
                'password' => 'garden2026',
                'password_confirmation' => 'garden2026',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $fon = User::where('username', 'fon')->firstOrFail();
        $this->assertNull($fon->email);
        $this->assertTrue(Hash::check('garden2026', $fon->password));
        $this->assertTrue($fon->hasAbility('requests.read'));
        $this->assertFalse($fon->hasAbility('bookings.confirm'));
        $this->assertFalse($fon->hasAbility('slips.verify'));

        // Without "requests.read" the course and feedback inboxes are closed to them.
        $fon->update(['abilities' => ['slips.verify']]);
        $this->actingAs($fon->refresh());
        $this->get('/admin/feedback')->assertForbidden();
        $this->get('/admin/course-registrations')->assertForbidden();
    }

    public function test_weak_or_mismatched_passwords_and_taken_usernames_are_refused(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'ทดสอบ',
                'username' => 'staff',
                'role' => User::ROLE_STAFF,
                'password' => '1234',
                'password_confirmation' => '12345',
            ])
            ->call('create')
            ->assertHasFormErrors(['username' => 'unique', 'password', 'password_confirmation']);
    }

    public function test_staff_set_up_before_per_person_abilities_keep_every_staff_ability(): void
    {
        $this->assertNull($this->staff->abilities);
        foreach (User::STAFF_ABILITIES as $ability) {
            $this->assertTrue($this->staff->hasAbility($ability));
        }
        $this->assertFalse($this->staff->hasAbility('revenue.view'));

        // The edit form shows those abilities ticked, so saving does not take them away.
        $this->actingAs($this->owner);
        Livewire::test(EditUser::class, ['record' => $this->staff->id])
            ->assertFormSet(['abilities' => User::STAFF_ABILITIES])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(User::STAFF_ABILITIES, $this->staff->refresh()->abilities);
    }

    public function test_switching_a_user_off_locks_them_out(): void
    {
        $this->actingAs($this->owner);
        Livewire::test(ListUsers::class)->call('updateTableColumnState', 'is_active', (string) $this->staff->id, false);
        $this->assertFalse($this->staff->refresh()->is_active);

        $this->actingAs($this->staff);
        $this->get('/admin')->assertForbidden();
    }

    public function test_owner_cannot_lock_out_or_delete_themselves(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(ListUsers::class)
            ->assertTableActionHidden('delete', $this->owner)
            ->assertTableActionHidden('setPassword', $this->owner)
            ->assertTableActionVisible('delete', $this->staff);

        // Role and active switch are locked on your own account, so a save keeps them.
        Livewire::test(EditUser::class, ['record' => $this->owner->id])
            ->fillForm(['role' => User::ROLE_STAFF, 'is_active' => false, 'name' => 'เจ้าของ'])
            ->call('save');

        $this->owner->refresh();
        $this->assertSame(User::ROLE_OWNER, $this->owner->role);
        $this->assertTrue($this->owner->is_active);
        $this->assertSame('เจ้าของ', $this->owner->name);
    }

    public function test_owner_sets_a_new_password_for_staff(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(ListUsers::class)
            ->callTableAction('setPassword', $this->staff, ['password' => 'newgarden99', 'password_confirmation' => 'newgarden99'])
            ->assertHasNoTableActionErrors();

        $this->assertTrue(Hash::check('newgarden99', $this->staff->refresh()->password));
    }

    public function test_change_own_password_needs_the_current_one(): void
    {
        $this->staff->update(['password' => 'oldpass11']);
        $this->actingAs($this->staff);

        Livewire::test(ChangePassword::class)
            ->fillForm(['current_password' => 'wrong', 'password' => 'brandnew22', 'password_confirmation' => 'brandnew22'])
            ->call('save')
            ->assertHasFormErrors(['current_password']);

        Livewire::test(ChangePassword::class)
            ->fillForm(['current_password' => 'oldpass11', 'password' => 'brandnew22', 'password_confirmation' => 'brandnew22'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('brandnew22', $this->staff->refresh()->password));
    }

    public function test_starter_password_shows_a_reminder_after_login(): void
    {
        $this->owner->update(['password' => '1234']);

        auth()->login($this->owner);
        $this->assertTrue(session('weak_password'));
        $this->get('/admin')->assertOk()->assertSee('รหัสผ่านของบัญชีนี้เดาง่ายเกินไป');

        $this->owner->update(['password' => 'strongpass77']);
        auth()->login($this->owner);
        $this->assertFalse(session('weak_password'));
    }
}
