<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Announcement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use ReflectionMethod;
use Tests\TestCase;

class AnnouncementModelTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_announcement_uses_expected_table_fillable_and_casts(): void
    {
        $user = $this->createUser();
        $activity = $this->createActivity();

        $announcement = $this->createAnnouncement($user, $activity, [
            'title' => 'Pengumuman Rapat Anggota',
            'content' => 'Rapat anggota akan dilaksanakan pada hari Sabtu.',
            'category' => 'Kegiatan',
            'image' => 'pengumuman/rapat-anggota.jpg',
            'is_important' => true,
            'status' => 'published',
            'published_at' => '2026-12-01 08:00:00',
        ]);

        $this->assertSame('announcements', $announcement->getTable());
        $this->assertIsBool($announcement->is_important);
        $this->assertTrue($announcement->is_important);
        $this->assertInstanceOf(Carbon::class, $announcement->published_at);
        $this->assertSame('2026-12-01 08:00:00', $announcement->published_at->format('Y-m-d H:i:s'));
        $this->assertTrue($announcement->user->is($user));
        $this->assertTrue($announcement->activity->is($activity));
        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'user_id' => $user->id,
            'activity_id' => $activity->id,
            'title' => 'Pengumuman Rapat Anggota',
            'content' => 'Rapat anggota akan dilaksanakan pada hari Sabtu.',
            'category' => 'Kegiatan',
            'image' => 'pengumuman/rapat-anggota.jpg',
            'is_important' => true,
            'status' => 'published',
        ]);
    }

    public function test_announcement_defaults_to_draft_umum_and_not_important(): void
    {
        $announcement = $this->createAnnouncement();

        $this->assertSame('draft', $announcement->status);
        $this->assertSame('Umum', $announcement->category);
        $this->assertFalse($announcement->is_important);
        $this->assertFalse($announcement->isImportant());
        $this->assertNull($announcement->published_at);
        $this->assertFalse($announcement->isPublished());
        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'status' => 'draft',
            'category' => 'Umum',
            'is_important' => false,
            'published_at' => null,
        ]);
    }

    public function test_activity_has_many_announcements(): void
    {
        $activity = $this->createActivity();
        $first = $this->createAnnouncement(activity: $activity);
        $second = $this->createAnnouncement(activity: $activity);

        $this->assertSame(2, $activity->announcements()->count());
        $this->assertTrue($activity->announcements->contains($first));
        $this->assertTrue($activity->announcements->contains($second));
    }

    public function test_published_scope_and_helper_respect_schedule(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-02 10:00:00'));

        $user = $this->createUser();

        $publishedPast = $this->createAnnouncement($user, attributes: [
            'status' => 'published',
            'published_at' => '2026-12-01 08:00:00',
        ]);
        $publishedFuture = $this->createAnnouncement($user, attributes: [
            'status' => 'published',
            'published_at' => '2026-12-03 08:00:00',
        ]);
        $publishedWithoutDate = $this->createAnnouncement($user, attributes: [
            'status' => 'published',
            'published_at' => null,
        ]);
        $draftWithDate = $this->createAnnouncement($user, attributes: [
            'status' => 'draft',
            'published_at' => '2026-12-01 08:00:00',
        ]);
        $archivedWithDate = $this->createAnnouncement($user, attributes: [
            'status' => 'archived',
            'published_at' => '2026-12-01 08:00:00',
        ]);

        $this->assertTrue($publishedPast->isPublished());
        $this->assertFalse($publishedFuture->isPublished());
        $this->assertFalse($publishedWithoutDate->isPublished());
        $this->assertFalse($draftWithDate->isPublished());
        $this->assertFalse($archivedWithDate->isPublished());

        $this->assertSame(
            [$publishedPast->id],
            Announcement::published()->pluck('id')->all()
        );
    }

    public function test_draft_and_archived_scopes(): void
    {
        $draft = $this->createAnnouncement(attributes: ['status' => 'draft']);
        $archived = $this->createAnnouncement(attributes: ['status' => 'archived']);
        $this->createAnnouncement(attributes: [
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);

        $this->assertSame([$draft->id], Announcement::draft()->pluck('id')->all());
        $this->assertSame([$archived->id], Announcement::archived()->pluck('id')->all());
    }

    public function test_important_category_and_search_scopes(): void
    {
        $important = $this->createAnnouncement(attributes: [
            'title' => 'Rapat Koordinasi Divisi',
            'content' => 'Pembahasan program kerja divisi.',
            'category' => 'Kegiatan',
            'is_important' => true,
        ]);
        $academic = $this->createAnnouncement(attributes: [
            'title' => 'Info Akademik',
            'content' => 'Pendaftaran beasiswa semester depan.',
            'category' => 'Akademik',
        ]);
        $this->createAnnouncement(attributes: [
            'title' => 'Informasi Umum',
            'content' => 'Informasi lain untuk anggota.',
            'category' => 'Umum',
        ]);

        $this->assertSame([$important->id], Announcement::important()->pluck('id')->all());
        $this->assertSame([$academic->id], Announcement::category('Akademik')->pluck('id')->all());
        $this->assertSame(3, Announcement::category(null)->count());
        $this->assertSame(3, Announcement::category('   ')->count());
        $this->assertSame([$important->id], Announcement::search('Rapat')->pluck('id')->all());
        $this->assertSame([$academic->id], Announcement::search('Beasiswa')->pluck('id')->all());
        $this->assertSame(3, Announcement::search(null)->count());
        $this->assertSame(3, Announcement::search('   ')->count());
    }

    public function test_announcement_declares_domain_relationships(): void
    {
        $relations = [
            'user' => BelongsTo::class,
            'activity' => BelongsTo::class,
            'notifications' => HasMany::class,
        ];

        foreach ($relations as $relation => $expectedType) {
            $method = new ReflectionMethod(Announcement::class, $relation);

            $this->assertTrue($method->isPublic(), "Relasi {$relation} harus public.");
            $this->assertSame(
                $expectedType,
                (string) $method->getReturnType(),
                "Tipe relasi {$relation} tidak sesuai."
            );
        }
    }

    public function test_deleting_activity_keeps_announcement_and_clears_reference(): void
    {
        $activity = $this->createActivity();
        $announcement = $this->createAnnouncement(activity: $activity);

        $activity->delete();

        $announcement->refresh();

        $this->assertNull($announcement->activity_id);
        $this->assertNull($announcement->activity);
        $this->assertDatabaseHas('announcements', ['id' => $announcement->id]);
    }

    private function createUser(): User
    {
        return User::create([
            'name' => 'Pembuat Pengumuman',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
        ]);
    }

    private function createActivity(): Activity
    {
        return Activity::create([
            'voting_id' => null,
            'title' => 'Kegiatan Uji',
            'type' => 'Rapat',
            'description' => 'Deskripsi kegiatan uji.',
            'starts_at' => now()->addDays(3),
            'location' => 'Aula Kampus',
            'status' => 'upcoming',
            'image' => null,
        ]);
    }

    private function createAnnouncement(
        ?User $user = null,
        ?Activity $activity = null,
        array $attributes = []
    ): Announcement {
        $user ??= $this->createUser();

        return Announcement::create(array_merge([
            'user_id' => $user->id,
            'activity_id' => $activity?->id,
            'title' => 'Pengumuman Uji',
            'content' => 'Isi pengumuman uji.',
            'category' => 'Umum',
            'image' => null,
            'is_important' => false,
            'status' => 'draft',
            'published_at' => null,
        ], $attributes));
    }
}
