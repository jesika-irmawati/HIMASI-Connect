<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AnnouncementSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_announcements_table_has_expected_schema(): void
    {
        $this->assertTrue(Schema::hasColumns('announcements', [
            'id',
            'user_id',
            'activity_id',
            'title',
            'content',
            'category',
            'image',
            'is_important',
            'status',
            'published_at',
            'created_at',
            'updated_at',
        ]));

        $this->assertColumnTypeIs('announcements', 'user_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('announcements', 'activity_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('announcements', 'title', ['varchar']);
        $this->assertColumnTypeIs('announcements', 'content', ['text']);
        $this->assertColumnTypeIs('announcements', 'category', ['varchar']);
        $this->assertColumnTypeIs('announcements', 'image', ['varchar']);
        $this->assertColumnTypeIs('announcements', 'is_important', ['boolean', 'tinyint']);
        $this->assertColumnTypeIs('announcements', 'status', ['varchar', 'enum']);
        $this->assertColumnTypeIs('announcements', 'published_at', ['datetime', 'timestamp']);

        $this->assertFalse($this->column('announcements', 'user_id')['nullable']);
        $this->assertFalse($this->column('announcements', 'title')['nullable']);
        $this->assertFalse($this->column('announcements', 'content')['nullable']);
        $this->assertFalse($this->column('announcements', 'category')['nullable']);
        $this->assertFalse($this->column('announcements', 'is_important')['nullable']);
        $this->assertFalse($this->column('announcements', 'status')['nullable']);

        $this->assertTrue($this->column('announcements', 'activity_id')['nullable']);
        $this->assertTrue($this->column('announcements', 'image')['nullable']);
        $this->assertTrue($this->column('announcements', 'published_at')['nullable']);

        $this->assertHasIndex('announcements', ['status']);
        $this->assertHasIndex('announcements', ['category']);
        $this->assertHasIndex('announcements', ['is_important']);
        $this->assertHasIndex('announcements', ['published_at']);
        $this->assertHasIndex('announcements', ['status', 'published_at']);

        $this->assertForeignKey('announcements', 'user_id', 'users', 'restrict');
        $this->assertForeignKey('announcements', 'activity_id', 'activities', 'set null');
    }

    public function test_announcement_defaults_and_status_values_are_valid(): void
    {
        $announcementId = $this->createAnnouncement();

        $announcement = DB::table('announcements')->find($announcementId);

        $this->assertSame('draft', $announcement->status);
        $this->assertSame('Umum', $announcement->category);
        $this->assertFalse((bool) $announcement->is_important);
        $this->assertSame('Pengumuman Uji', $announcement->title);
        $this->assertSame('Isi pengumuman uji.', $announcement->content);
        $this->assertNull($announcement->published_at);

        foreach (['draft', 'published', 'archived'] as $status) {
            DB::table('announcements')->where('id', $announcementId)->update(['status' => $status]);
            $this->assertSame($status, DB::table('announcements')->where('id', $announcementId)->value('status'));
        }

        $this->expectException(QueryException::class);
        DB::table('announcements')->where('id', $announcementId)->update(['status' => 'deleted']);
    }

    public function test_deleting_activity_keeps_announcement_and_clears_its_reference(): void
    {
        $activityId = $this->createActivity();
        $announcementId = $this->createAnnouncement($activityId);

        DB::table('activities')->where('id', $activityId)->delete();

        $announcement = DB::table('announcements')->find($announcementId);

        $this->assertNotNull($announcement, 'Pengumuman harus tetap ada setelah kegiatannya dihapus.');
        $this->assertNull($announcement->activity_id);
    }

    public function test_user_with_announcement_cannot_be_deleted(): void
    {
        $userId = $this->createUser();
        $announcementId = $this->createAnnouncement(null, $userId);

        try {
            DB::table('users')->where('id', $userId)->delete();
            $this->fail('User yang memiliki pengumuman seharusnya tidak dapat dihapus.');
        } catch (QueryException $exception) {
            $this->assertStringContainsStringIgnoringCase('foreign key', $exception->getMessage());
        }

        $this->assertDatabaseHas('users', ['id' => $userId]);
        $this->assertDatabaseHas('announcements', ['id' => $announcementId]);
    }

    public function test_invalid_foreign_keys_are_rejected(): void
    {
        $invalidRows = [
            [
                'user_id' => 999999,
                'title' => 'Pengumuman tanpa pengguna',
                'content' => 'Harus ditolak oleh foreign key.',
            ],
            [
                'user_id' => $this->createUser(),
                'activity_id' => 999999,
                'title' => 'Pengumuman tanpa kegiatan',
                'content' => 'Harus ditolak oleh foreign key.',
            ],
        ];

        foreach ($invalidRows as $row) {
            try {
                DB::table('announcements')->insert($row + [
                    'category' => 'Umum',
                    'is_important' => false,
                    'status' => 'draft',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->fail('Foreign key pada tabel announcements seharusnya menolak data tidak valid.');
            } catch (QueryException $exception) {
                $this->assertStringContainsStringIgnoringCase('foreign key', $exception->getMessage());
            }
        }
    }

    /**
     * @param  array<int, string>  $expectedTypes
     */
    private function assertColumnTypeIs(string $table, string $column, array $expectedTypes): void
    {
        $this->assertContains(
            strtolower($this->column($table, $column)['type_name']),
            $expectedTypes,
            "Tipe kolom {$table}.{$column} tidak sesuai."
        );
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function assertHasIndex(string $table, array $columns): void
    {
        $index = collect(Schema::getIndexes($table))
            ->first(fn (array $index) => $index['columns'] === $columns);

        $this->assertNotNull($index, 'Index ('.implode(', ', $columns).") pada tabel {$table} tidak ditemukan.");
    }

    private function assertForeignKey(string $table, string $column, string $foreignTable, string $onDelete): void
    {
        $foreignKey = collect(Schema::getForeignKeys($table))
            ->first(fn (array $foreignKey) => $foreignKey['columns'] === [$column]);

        $this->assertNotNull($foreignKey, "Foreign key {$table}.{$column} tidak ditemukan.");
        $this->assertSame($foreignTable, $foreignKey['foreign_table']);
        $this->assertSame($onDelete, strtolower($foreignKey['on_delete']));
    }

    /**
     * @return array<string, mixed>
     */
    private function column(string $table, string $name): array
    {
        $column = collect(Schema::getColumns($table))->firstWhere('name', $name);

        $this->assertNotNull($column, "Kolom {$table}.{$name} tidak ditemukan.");

        return $column;
    }

    private function createUser(): int
    {
        return DB::table('users')->insertGetId([
            'name' => 'Uji Pengumuman',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createActivity(): int
    {
        return DB::table('activities')->insertGetId([
            'title' => 'Kegiatan Pengumuman Uji',
            'description' => 'Deskripsi kegiatan untuk pengujian pengumuman.',
            'starts_at' => now(),
            'status' => 'upcoming',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createAnnouncement(?int $activityId = null, ?int $userId = null, array $attributes = []): int
    {
        if ($userId === null) {
            $userId = $this->createUser();
        }

        return DB::table('announcements')->insertGetId(array_merge([
            'user_id' => $userId,
            'activity_id' => $activityId,
            'title' => 'Pengumuman Uji',
            'content' => 'Isi pengumuman uji.',
            'category' => 'Umum',
            'image' => null,
            'is_important' => false,
            'status' => 'draft',
            'published_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }
}
