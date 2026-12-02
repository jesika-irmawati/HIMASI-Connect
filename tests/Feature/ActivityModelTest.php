<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Voting;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class ActivityModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_uses_expected_table_fillable_defaults_and_casts(): void
    {
        $voting = $this->createVoting();

        $activity = Activity::create([
            'voting_id' => $voting->id,
            'title' => 'Rapat Anggota',
            'type' => 'Rapat',
            'description' => 'Rapat koordinasi program kerja.',
            'starts_at' => '2026-12-05 09:00:00',
            'location' => 'Aula Kampus',
            'status' => 'ongoing',
            'image' => 'kegiatan/rapat-anggota.jpg',
        ]);

        $this->assertSame('activities', $activity->getTable());
        $this->assertInstanceOf(Carbon::class, $activity->starts_at);
        $this->assertSame('2026-12-05 09:00:00', $activity->starts_at->format('Y-m-d H:i:s'));
        $this->assertTrue($activity->voting->is($voting));
        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'voting_id' => $voting->id,
            'title' => 'Rapat Anggota',
            'type' => 'Rapat',
            'description' => 'Rapat koordinasi program kerja.',
            'location' => 'Aula Kampus',
            'status' => 'ongoing',
            'image' => 'kegiatan/rapat-anggota.jpg',
        ]);
    }

    public function test_activity_defaults_to_upcoming_status(): void
    {
        $activity = $this->createActivity();

        $this->assertSame('upcoming', $activity->status);
        $this->assertTrue($activity->isUpcoming());
        $this->assertFalse($activity->isOngoing());
        $this->assertFalse($activity->isCompleted());
        $this->assertFalse($activity->isCancelled());
        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'status' => 'upcoming',
        ]);
    }

    public function test_activity_status_scopes_and_helpers(): void
    {
        $activities = [];

        foreach (['upcoming', 'ongoing', 'completed', 'cancelled'] as $status) {
            $activities[$status] = $this->createActivity(['status' => $status]);
        }

        $this->assertTrue($activities['upcoming']->isUpcoming());
        $this->assertTrue($activities['ongoing']->isOngoing());
        $this->assertTrue($activities['completed']->isCompleted());
        $this->assertTrue($activities['cancelled']->isCancelled());

        $this->assertFalse($activities['upcoming']->isOngoing());
        $this->assertFalse($activities['ongoing']->isCompleted());
        $this->assertFalse($activities['completed']->isCancelled());

        $this->assertSame(
            [$activities['upcoming']->id],
            Activity::upcoming()->pluck('id')->all()
        );
        $this->assertSame(
            [$activities['ongoing']->id],
            Activity::ongoing()->pluck('id')->all()
        );
        $this->assertSame(
            [$activities['completed']->id],
            Activity::completed()->pluck('id')->all()
        );
        $this->assertSame(
            [$activities['cancelled']->id],
            Activity::cancelled()->pluck('id')->all()
        );
        $this->assertSame(1, Activity::status('ongoing')->count());
        $this->assertSame(0, Activity::status('archived')->count());
    }

    public function test_activity_search_scope_matches_title_description_and_location(): void
    {
        $titleMatch = $this->createActivity([
            'title' => 'Rapat Koordinasi Divisi',
            'description' => 'Pembahasan program kerja.',
            'location' => 'Ruang 1',
        ]);
        $descriptionMatch = $this->createActivity([
            'title' => 'Pelatihan Kepemimpinan',
            'description' => 'Materi seminar kepemimpinan anggota.',
            'location' => 'Ruang 2',
        ]);
        $locationMatch = $this->createActivity([
            'title' => 'Kunjungan Organisasi',
            'description' => 'Silaturahmi dengan organisasi lain.',
            'location' => 'Aula Kampus',
        ]);
        $this->createActivity([
            'title' => 'Kegiatan Lain',
            'description' => 'Tidak relevan dengan pencarian.',
            'location' => null,
        ]);

        $this->assertSame(
            [$titleMatch->id],
            Activity::search('Rapat')->pluck('id')->all()
        );
        $this->assertSame(
            [$descriptionMatch->id],
            Activity::search('seminar')->pluck('id')->all()
        );
        $this->assertSame(
            [$locationMatch->id],
            Activity::search('Aula')->pluck('id')->all()
        );
        $this->assertSame(4, Activity::search(null)->count());
        $this->assertSame(4, Activity::search('   ')->count());
    }

    public function test_activity_nullable_fields_can_be_null(): void
    {
        $activity = $this->createActivity([
            'voting_id' => null,
            'type' => null,
            'location' => null,
            'image' => null,
        ]);

        $this->assertNull($activity->voting_id);
        $this->assertNull($activity->type);
        $this->assertNull($activity->location);
        $this->assertNull($activity->image);
        $this->assertNull($activity->voting);
        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'voting_id' => null,
            'type' => null,
            'location' => null,
            'image' => null,
        ]);
    }

    public function test_activity_declares_domain_relationships(): void
    {
        $relations = [
            'voting' => BelongsTo::class,
            'tasks' => HasMany::class,
            'announcements' => HasMany::class,
            'documents' => HasMany::class,
        ];

        foreach ($relations as $relation => $expectedType) {
            $method = new ReflectionMethod(Activity::class, $relation);

            $this->assertTrue($method->isPublic(), "Relasi {$relation} harus public.");
            $this->assertSame(
                $expectedType,
                (string) $method->getReturnType(),
                "Tipe relasi {$relation} tidak sesuai."
            );
        }
    }

    public function test_deleting_voting_keeps_activity_and_clears_reference(): void
    {
        $voting = $this->createVoting();
        $activity = $this->createActivity(['voting_id' => $voting->id]);

        $voting->delete();

        $activity->refresh();

        $this->assertNull($activity->voting_id);
        $this->assertNull($activity->voting);
        $this->assertDatabaseHas('activities', ['id' => $activity->id]);
    }

    private function createVoting(): Voting
    {
        return Voting::create([
            'discussion_id' => null,
            'title' => 'Voting Kegiatan',
            'question' => 'Apakah kegiatan disetujui?',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(7),
        ]);
    }

    private function createActivity(array $attributes = []): Activity
    {
        return Activity::create(array_merge([
            'voting_id' => null,
            'title' => 'Kegiatan Uji',
            'type' => 'Rapat',
            'description' => 'Deskripsi kegiatan uji.',
            'starts_at' => now()->addDays(3),
            'location' => 'Aula Kampus',
            'status' => 'upcoming',
            'image' => null,
        ], $attributes));
    }
}
