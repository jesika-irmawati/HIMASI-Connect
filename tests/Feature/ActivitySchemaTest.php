<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ActivitySchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_activities_table_has_expected_schema(): void
    {
        $this->assertTrue(Schema::hasColumns('activities', [
            'id',
            'voting_id',
            'title',
            'type',
            'description',
            'starts_at',
            'location',
            'status',
            'image',
            'created_at',
            'updated_at',
        ]));

        $this->assertColumnTypeIs('activities', 'voting_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('activities', 'title', ['varchar']);
        $this->assertColumnTypeIs('activities', 'type', ['varchar']);
        $this->assertColumnTypeIs('activities', 'description', ['text']);
        $this->assertColumnTypeIs('activities', 'starts_at', ['datetime', 'timestamp']);
        $this->assertColumnTypeIs('activities', 'location', ['varchar']);
        $this->assertColumnTypeIs('activities', 'status', ['varchar', 'enum']);
        $this->assertColumnTypeIs('activities', 'image', ['varchar']);

        $this->assertTrue(
            $this->column('activities', 'voting_id')['nullable'],
            'Kolom activities.voting_id harus nullable karena kegiatan boleh berdiri sendiri.'
        );
        $this->assertTrue(
            $this->column('activities', 'type')['nullable'],
            'Kolom activities.type harus nullable.'
        );
        $this->assertTrue(
            $this->column('activities', 'location')['nullable'],
            'Kolom activities.location harus nullable.'
        );
        $this->assertTrue(
            $this->column('activities', 'image')['nullable'],
            'Kolom activities.image harus nullable.'
        );

        foreach (['title', 'description', 'starts_at', 'status'] as $column) {
            $this->assertFalse(
                $this->column('activities', $column)['nullable'],
                "Kolom activities.{$column} tidak boleh nullable."
            );
        }

        $this->assertHasIndex('activities', ['voting_id'], true);
        $this->assertHasIndex('activities', ['status']);
        $this->assertHasIndex('activities', ['starts_at']);
        $this->assertForeignKey('activities', 'voting_id', 'votings', 'set null');
    }

    public function test_activity_defaults_and_status_values_are_valid(): void
    {
        $activityId = $this->createActivity();

        $activity = DB::table('activities')->find($activityId);

        $this->assertSame('upcoming', $activity->status);
        $this->assertSame('Kegiatan Uji', $activity->title);
        $this->assertSame('Deskripsi kegiatan uji.', $activity->description);
        $this->assertNotNull($activity->starts_at);

        foreach (['upcoming', 'ongoing', 'completed', 'cancelled'] as $status) {
            DB::table('activities')->where('id', $activityId)->update(['status' => $status]);
            $this->assertSame($status, DB::table('activities')->where('id', $activityId)->value('status'));
        }

        $this->expectException(QueryException::class);
        DB::table('activities')->where('id', $activityId)->update(['status' => 'archived']);
    }

    public function test_deleting_voting_keeps_activity_and_clears_its_reference(): void
    {
        $votingId = $this->createVoting();
        $activityId = $this->createActivity($votingId);

        DB::table('votings')->where('id', $votingId)->delete();

        $activity = DB::table('activities')->find($activityId);

        $this->assertNotNull($activity, 'Kegiatan harus tetap ada setelah voting-nya dihapus.');
        $this->assertNull($activity->voting_id);
    }

    public function test_activity_has_at_most_one_voting(): void
    {
        $firstVotingId = $this->createVoting();
        $secondVotingId = $this->createVoting();

        $this->createActivity($firstVotingId);

        try {
            $this->createActivity($firstVotingId);
            $this->fail('Satu voting seharusnya hanya dapat dikaitkan dengan satu kegiatan.');
        } catch (QueryException $exception) {
            $this->assertStringContainsStringIgnoringCase('unique', $exception->getMessage());
        }

        $this->createActivity($secondVotingId);

        $this->assertSame(2, DB::table('activities')->count());
    }

    public function test_invalid_foreign_keys_are_rejected(): void
    {
        try {
            DB::table('activities')->insert([
                'voting_id' => 999999,
                'title' => 'Kegiatan tanpa voting',
                'description' => 'Harus ditolak oleh foreign key.',
                'starts_at' => now(),
                'status' => 'upcoming',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->fail('Foreign key pada tabel activities seharusnya menolak data tidak valid.');
        } catch (QueryException $exception) {
            $this->assertStringContainsStringIgnoringCase('foreign key', $exception->getMessage());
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
    private function assertHasIndex(string $table, array $columns, bool $unique = false): void
    {
        $index = collect(Schema::getIndexes($table))
            ->first(fn (array $index) => $index['columns'] === $columns && (bool) $index['unique'] === $unique);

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

    private function createVoting(): int
    {
        return DB::table('votings')->insertGetId([
            'title' => 'Voting Uji',
            'question' => 'Apakah setuju?',
            'starts_at' => now(),
            'ends_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createActivity(?int $votingId = null, array $attributes = []): int
    {
        return DB::table('activities')->insertGetId(array_merge([
            'voting_id' => $votingId,
            'title' => 'Kegiatan Uji',
            'type' => 'Seminar',
            'description' => 'Deskripsi kegiatan uji.',
            'starts_at' => now(),
            'location' => 'Ruang Uji',
            'status' => 'upcoming',
            'image' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }
}
