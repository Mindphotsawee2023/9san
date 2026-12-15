<?php

namespace Tests\Feature;

use App\Filament\Resources\PaymentAccounts\Pages\CreatePaymentAccount;
use App\Filament\Support\Uploads;
use App\Models\User;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** SVG files can carry script, so admin image uploads accept only bitmap formats. */
class ImageUploadTypesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_image_upload_field_is_limited_to_bitmap_types(): void
    {
        $missing = [];
        foreach (File::allFiles(app_path('Filament')) as $file) {
            $code = $file->getContents();
            // Each ->image() must be followed (next call) by ->acceptedFileTypes(Uploads::IMAGE_TYPES).
            preg_match_all('/->image\(\)\s*(->\w+\([^)]*\))/', $code, $m);
            foreach ($m[1] as $next) {
                if ($next !== '->acceptedFileTypes(Uploads::IMAGE_TYPES)') {
                    $missing[] = $file->getRelativePathname();
                }
            }
        }

        $this->assertSame([], $missing, 'Image upload fields without Uploads::IMAGE_TYPES');
        $this->assertNotContains('image/svg+xml', Uploads::IMAGE_TYPES);
    }

    public function test_an_svg_upload_is_refused(): void
    {
        Storage::fake('public');
        $this->seed(StarterDataSeeder::class);
        $this->actingAs(User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]));

        $svg = UploadedFile::fake()->createWithContent('qr.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        Livewire::test(CreatePaymentAccount::class)
            ->fillForm(['bank_name' => 'กสิกรไทย', 'account_number' => '123', 'qr_path' => $svg])
            ->call('create')
            ->assertHasFormErrors(['qr_path']);

        Livewire::test(CreatePaymentAccount::class)
            ->fillForm(['bank_name' => 'กสิกรไทย', 'account_number' => '123', 'qr_path' => UploadedFile::fake()->image('qr.png')])
            ->call('create')
            ->assertHasNoFormErrors();
    }
}
