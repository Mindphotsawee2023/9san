<?php

namespace Tests\Feature;

use App\Filament\Resources\Feedback\FeedbackResource;
use App\Filament\Resources\Feedback\Pages\ListFeedback;
use App\Filament\Resources\Feedback\Pages\ViewFeedback;
use App\Models\Feedback;
use App\Models\User;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminFeedbackTest extends TestCase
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

    private function feedback(array $overrides = []): Feedback
    {
        return Feedback::create(array_merge([
            'visit_status' => 'visited',
            'topic' => 'atmosphere',
            'rating' => 5,
            'message' => 'ร่มรื่นมาก',
            'name' => 'คุณเอ',
        ], $overrides));
    }

    public function test_a_comment_sent_from_the_site_shows_up_unread_in_the_inbox(): void
    {
        $this->post('/feedback', [
            'visit_status' => 'considering',
            'topic' => 'website',
            'rating' => 2,
            'message' => 'หาเบอร์โทรในเว็บไม่เจอเลย',
            'consent' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertSame('1', FeedbackResource::getNavigationBadge());

        $this->actingAs($this->staff);
        $this->get('/admin/feedback')->assertOk()->assertSee('หาเบอร์โทรในเว็บไม่เจอเลย');
    }

    public function test_opening_a_comment_marks_it_read_and_staff_cannot_delete(): void
    {
        $item = $this->feedback();
        $this->actingAs($this->staff);

        Livewire::test(ViewFeedback::class, ['record' => $item->id])
            ->assertSee('ร่มรื่นมาก')
            ->assertActionHidden('delete')
            ->assertActionVisible('markUnread');

        $this->assertNotNull($item->refresh()->read_at);
        $this->assertNull(FeedbackResource::getNavigationBadge());

        Livewire::test(ListFeedback::class)->assertTableActionHidden('delete', $item);
    }

    public function test_marking_read_and_unread_from_the_list(): void
    {
        $item = $this->feedback();
        $this->actingAs($this->staff);

        Livewire::test(ListFeedback::class)->callTableAction('markRead', $item);
        $this->assertNotNull($item->refresh()->read_at);

        Livewire::test(ListFeedback::class, ['activeTab' => 'all'])->callTableAction('markUnread', $item);
        $this->assertNull($item->refresh()->read_at);
    }

    public function test_tabs_split_unread_and_low_ratings(): void
    {
        $unread = $this->feedback(['message' => 'ข้อความใหม่']);
        $low = $this->feedback(['message' => 'ห้องน้ำไม่สะอาด', 'rating' => 1, 'read_at' => now()]);
        $old = $this->feedback(['message' => 'อ่านแล้วดีมาก', 'read_at' => now()]);
        $this->actingAs($this->owner);

        Livewire::test(ListFeedback::class)
            ->assertCanSeeTableRecords([$unread])
            ->assertCanNotSeeTableRecords([$low, $old]);

        Livewire::test(ListFeedback::class, ['activeTab' => 'low'])
            ->assertCanSeeTableRecords([$low])
            ->assertCanNotSeeTableRecords([$unread, $old]);

        Livewire::test(ListFeedback::class, ['activeTab' => 'all'])
            ->assertCanSeeTableRecords([$unread, $low, $old]);
    }

    public function test_owner_bulk_marks_read_and_deletes(): void
    {
        $a = $this->feedback();
        $b = $this->feedback(['message' => 'สอง']);
        $this->actingAs($this->owner);

        Livewire::test(ListFeedback::class)->callTableBulkAction('markReadMany', [$a, $b]);
        $this->assertSame(0, Feedback::unread()->count());

        Livewire::test(ListFeedback::class, ['activeTab' => 'all'])->callTableAction('delete', $a);
        $this->assertModelMissing($a);
    }

    public function test_rating_text_and_colour(): void
    {
        $this->assertSame('★★★★☆ ประทับใจ', FeedbackResource::ratingText(4));
        $this->assertSame('ไม่ได้ให้คะแนน', FeedbackResource::ratingText(null));
        $this->assertSame('danger', FeedbackResource::ratingColor(2));
        $this->assertSame('success', FeedbackResource::ratingColor(5));
    }
}
