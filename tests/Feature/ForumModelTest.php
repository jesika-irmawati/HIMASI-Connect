<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use ReflectionMethod;
use Tests\TestCase;

class ForumModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_discussion_uses_expected_table_and_fillable_attributes(): void
    {
        $user = $this->createUser();

        $discussion = Discussion::create([
            'user_id' => $user->id,
            'title' => 'Diskusi Anggaran Semester',
            'description' => 'Membahas rencana anggaran semester depan.',
            'category' => 'Kegiatan',
            'status' => 'closed',
        ]);

        $this->assertSame('discussions', $discussion->getTable());
        $this->assertDatabaseHas('discussions', [
            'id' => $discussion->id,
            'user_id' => $user->id,
            'title' => 'Diskusi Anggaran Semester',
            'description' => 'Membahas rencana anggaran semester depan.',
            'category' => 'Kegiatan',
            'status' => 'closed',
        ]);
    }

    public function test_discussion_defaults_to_umum_category_and_open_status(): void
    {
        $discussion = $this->createDiscussion();

        $this->assertSame('Umum', $discussion->category);
        $this->assertSame('open', $discussion->status);
        $this->assertTrue($discussion->isOpen());
        $this->assertFalse($discussion->isClosed());
        $this->assertDatabaseHas('discussions', [
            'id' => $discussion->id,
            'category' => 'Umum',
            'status' => 'open',
        ]);
    }

    public function test_discussion_belongs_to_user(): void
    {
        $user = $this->createUser();
        $discussion = $this->createDiscussion($user);

        $this->assertTrue($discussion->user->is($user));
    }

    public function test_discussion_status_scopes_filter_by_status(): void
    {
        $openOne = $this->createDiscussion();
        $openTwo = $this->createDiscussion();
        $closed = $this->createDiscussion(status: 'closed');

        $this->assertSame(
            [$openOne->id, $openTwo->id],
            Discussion::open()->orderBy('id')->pluck('id')->all()
        );
        $this->assertSame(
            [$closed->id],
            Discussion::closed()->orderBy('id')->pluck('id')->all()
        );
        $this->assertSame(2, Discussion::status('open')->count());
        $this->assertSame(1, Discussion::status('closed')->count());
    }

    public function test_discussion_category_scope_filters_and_ignores_empty_value(): void
    {
        $umum = $this->createDiscussion(category: 'Umum');
        $kegiatan = $this->createDiscussion(category: 'Kegiatan');
        $akademik = $this->createDiscussion(category: 'Akademik');

        $this->assertSame(
            [$kegiatan->id],
            Discussion::category('Kegiatan')->pluck('id')->all()
        );
        $this->assertSame(3, Discussion::category(null)->count());
        $this->assertSame(3, Discussion::category('   ')->count());
        $this->assertSame(
            [$umum->id, $kegiatan->id, $akademik->id],
            Discussion::category(null)->orderBy('id')->pluck('id')->all()
        );
    }

    public function test_discussion_search_scope_matches_title_and_description(): void
    {
        $titleMatch = $this->createDiscussion(title: 'Rapat Koordinasi Divisi');
        $descriptionMatch = $this->createDiscussion(
            title: 'Laporan Kegiatan',
            description: 'Ringkasan penggunaan anggaran kegiatan.'
        );
        $this->createDiscussion(
            title: 'Informasi Umum',
            description: 'Informasi lain untuk anggota.'
        );

        $this->assertSame(
            [$titleMatch->id],
            Discussion::search('Rapat')->orderBy('id')->pluck('id')->all()
        );
        $this->assertSame(
            [$descriptionMatch->id],
            Discussion::search('anggaran')->orderBy('id')->pluck('id')->all()
        );
        $this->assertSame(3, Discussion::search(null)->count());
        $this->assertSame(3, Discussion::search('   ')->count());
    }

    public function test_discussion_closed_helper_and_scope(): void
    {
        $discussion = $this->createDiscussion(status: 'closed');

        $this->assertFalse($discussion->isOpen());
        $this->assertTrue($discussion->isClosed());
        $this->assertSame(1, Discussion::closed()->count());
    }

    public function test_discussion_declares_messages_and_voting_relationships(): void
    {
        $relations = [
            'user' => BelongsTo::class,
            'messages' => HasMany::class,
            'voting' => HasOne::class,
        ];

        foreach ($relations as $relation => $expectedType) {
            $method = new ReflectionMethod(Discussion::class, $relation);

            $this->assertTrue($method->isPublic(), "Relasi {$relation} harus public.");
            $this->assertSame(
                $expectedType,
                (string) $method->getReturnType(),
                "Tipe relasi {$relation} tidak sesuai."
            );
        }
    }

    private function createUser(): User
    {
        return User::create([
            'name' => 'Pembuat Diskusi',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
        ]);
    }

    private function createDiscussion(
        ?User $user = null,
        string $title = 'Diskusi Uji',
        string $description = 'Deskripsi diskusi uji.',
        string $category = 'Umum',
        string $status = 'open'
    ): Discussion {
        $user ??= $this->createUser();

        return Discussion::create([
            'user_id' => $user->id,
            'title' => $title,
            'description' => $description,
            'category' => $category,
            'status' => $status,
        ]);
    }
}
