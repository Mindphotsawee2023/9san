<?php

namespace App\Console\Commands;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Creates (or resets) a garden-owner account from the server's command line,
 * for the first login on a fresh server or when every owner is locked out.
 */
class CreateOwner extends Command
{
    protected $signature = 'moments:owner {username? : ชื่อผู้ใช้สำหรับล็อกอิน}';

    protected $description = 'สร้างบัญชีเจ้าของสวน หรือตั้งรหัสผ่านใหม่ให้บัญชีเจ้าของสวนที่มีอยู่';

    public function handle(): int
    {
        $username = $this->argument('username') ?: $this->ask('ชื่อผู้ใช้ (ภาษาอังกฤษ/ตัวเลข)', 'admin');
        $existing = User::where('username', $username)->first();
        $name = $existing?->name ?? $this->ask('ชื่อที่แสดง', 'เจ้าของสวน');

        $password = $this->secret('รหัสผ่าน (อย่างน้อย 8 ตัว มีตัวอักษรและตัวเลข)');
        $confirm = $this->secret('พิมพ์รหัสผ่านอีกครั้ง');

        $validator = Validator::make(
            ['username' => $username, 'password' => $password, 'password_confirmation' => $confirm],
            [
                'username' => ['required', 'alpha_dash', 'min:3', 'max:50'],
                'password' => ['required', 'confirmed', UserResource::passwordRule(), 'not_in:'.implode(',', User::WEAK_PASSWORDS)],
            ],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = $existing ?? new User(['username' => $username, 'name' => $name]);
        $user->forceFill(['password' => $password, 'role' => User::ROLE_OWNER, 'is_active' => true, 'abilities' => null])->save();

        $this->info(($existing ? 'ตั้งรหัสผ่านใหม่ให้' : 'สร้างบัญชีเจ้าของสวน').' "'.$username.'" แล้ว ล็อกอินได้ที่ '.url('/admin'));

        return self::SUCCESS;
    }
}
