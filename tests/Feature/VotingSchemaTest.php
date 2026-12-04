<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class VotingSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_votings_table_has_expected_schema(): void
    {
        $this->assertTrue(Schema::hasColumns('votings', [
            'id',
            'user_id',
            'discussion_id',
            'title',
            'question',
            'starts_at',
            'ends_at',
            'status',
            'created_at',
            'updated_at',
        ]));

        $this->assertColumnTypeIs('votings', 'user_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('votings', 'discussion_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('votings', 'title', ['varchar']);
        $this->assertColumnTypeIs('votings', 'question', ['text']);
        $this->assertColumnTypeIs('votings', 'starts_at', ['datetime', 'timestamp']);
        $this->assertColumnTypeIs('votings', 'ends_at', ['datetime', 'timestamp']);
        $this->assertColumnTypeIs('votings', 'status', ['varchar', 'enum']);

        $this->assertTrue(
            $this->column('votings', 'user_id')['nullable'],
            'Kolom votings.user_id harus nullable agar voting lama tetap dapat dipertahankan.'
        );

        $this->assertTrue(
            $this->column('votings', 'discussion_id')['nullable'],
            'Kolom votings.discussion_id harus nullable karena voting boleh berdiri sendiri.'
        );

        foreach (['title', 'question', 'starts_at', 'ends_at', 'status'] as $column) {
            $this->assertFalse(
                $this->column('votings', $column)['nullable'],
                "Kolom votings.{$column} tidak boleh nullable."
            );
        }

        $this->assertHasIndex('votings', ['discussion_id'], true);
        $this->assertHasIndex('votings', ['status', 'ends_at']);
        $this->assertForeignKey('votings', 'discussion_id', 'discussions', 'set null');

        if ($this->supportsAlterTableForeignKeys()) {
            $this->assertForeignKey('votings', 'user_id', 'users', 'restrict');
        }
    }

    public function test_voting_options_table_has_expected_schema(): void
    {
        $this->assertTrue(Schema::hasColumns('voting_options', [
            'id',
            'voting_id',
            'name',
            'description',
            'created_at',
            'updated_at',
        ]));

        $this->assertColumnTypeIs('voting_options', 'voting_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('voting_options', 'name', ['varchar']);
        $this->assertColumnTypeIs('voting_options', 'description', ['text']);
        $this->assertColumnTypeIs('voting_options', 'created_at', ['datetime', 'timestamp']);

        $this->assertFalse(
            $this->column('voting_options', 'voting_id')['nullable'],
            'Kolom voting_options.voting_id tidak boleh nullable.'
        );
        $this->assertFalse(
            $this->column('voting_options', 'name')['nullable'],
            'Kolom voting_options.name tidak boleh nullable.'
        );
        $this->assertTrue(
            $this->column('voting_options', 'description')['nullable'],
            'Kolom voting_options.description harus nullable.'
        );

        $this->assertHasIndex('voting_options', ['voting_id', 'name'], true);
        $this->assertForeignKey('voting_options', 'voting_id', 'votings', 'cascade');
    }

    public function test_voting_defaults_and_status_values_are_valid(): void
    {
        $votingId = $this->createVoting();

        $voting = DB::table('votings')->find($votingId);

        $this->assertSame('active', $voting->status);
        $this->assertSame('Voting Uji', $voting->title);
        $this->assertSame('Apakah setuju?', $voting->question);
        $this->assertNotNull($voting->starts_at);
        $this->assertNotNull($voting->ends_at);

        DB::table('votings')->where('id', $votingId)->update(['status' => 'closed']);
        $this->assertSame('closed', DB::table('votings')->where('id', $votingId)->value('status'));

        $this->expectException(QueryException::class);
        DB::table('votings')->where('id', $votingId)->update(['status' => 'archived']);
    }

    public function test_deleting_voting_cascades_its_options(): void
    {
        $votingId = $this->createVoting();
        $optionIds = [
            $this->createOption($votingId, ['name' => 'Setuju']),
            $this->createOption($votingId, ['name' => 'Tidak Setuju']),
        ];

        DB::table('votings')->where('id', $votingId)->delete();

        $this->assertDatabaseMissing('votings', ['id' => $votingId]);

        foreach ($optionIds as $optionId) {
            $this->assertDatabaseMissing('voting_options', ['id' => $optionId]);
        }
    }

    public function test_deleting_discussion_keeps_voting_and_clears_its_reference(): void
    {
        $userId = $this->createUser();
        $discussionId = $this->createDiscussion($userId);
        $votingId = $this->createVoting($discussionId);

        DB::table('discussions')->where('id', $discussionId)->delete();

        $voting = DB::table('votings')->find($votingId);

        $this->assertNotNull($voting, 'Voting harus tetap ada setelah diskusinya dihapus.');
        $this->assertNull($voting->discussion_id);
    }

    public function test_voting_has_at_most_one_discussion_and_allows_multiple_unlinked_votings(): void
    {
        $userId = $this->createUser();
        $discussionId = $this->createDiscussion($userId);
        $this->createVoting($discussionId);

        try {
            $this->createVoting($discussionId);
            $this->fail('Diskusi seharusnya hanya boleh memiliki satu voting.');
        } catch (QueryException $exception) {
            $this->assertStringContainsStringIgnoringCase('unique', $exception->getMessage());
        }

        $this->assertSame(1, DB::table('votings')->where('discussion_id', $discussionId)->count());

        $this->createVoting();
        $this->createVoting();

        $this->assertSame(2, DB::table('votings')->whereNull('discussion_id')->count());
    }

    public function test_option_names_are_unique_within_a_voting(): void
    {
        $firstVotingId = $this->createVoting();
        $secondVotingId = $this->createVoting();

        $this->createOption($firstVotingId, ['name' => 'Setuju']);
        $this->createOption($firstVotingId, ['name' => 'Tidak Setuju']);
        $this->createOption($secondVotingId, ['name' => 'Setuju']);

        try {
            $this->createOption($firstVotingId, ['name' => 'Setuju']);
            $this->fail('Nama pilihan harus unik dalam satu voting.');
        } catch (QueryException $exception) {
            $this->assertStringContainsStringIgnoringCase('unique', $exception->getMessage());
        }

        $this->assertSame(2, DB::table('voting_options')->where('voting_id', $firstVotingId)->count());
        $this->assertSame(1, DB::table('voting_options')->where('voting_id', $secondVotingId)->count());
    }

    public function test_invalid_foreign_keys_are_rejected(): void
    {
        $invalidRows = [
            [
                'votings',
                [
                    'discussion_id' => 999999,
                    'title' => 'Voting tanpa diskusi',
                    'question' => 'Harus ditolak oleh foreign key.',
                    'starts_at' => now(),
                    'ends_at' => now()->addDay(),
                ],
            ],
            [
                'voting_options',
                [
                    'voting_id' => 999999,
                    'name' => 'Pilihan tanpa voting',
                    'description' => 'Harus ditolak oleh foreign key.',
                ],
            ],
        ];

        if ($this->supportsAlterTableForeignKeys()) {
            $invalidRows[] = [
                'votings',
                [
                    'user_id' => 999999,
                    'title' => 'Voting tanpa pembuat',
                    'question' => 'Harus ditolak oleh foreign key.',
                    'starts_at' => now(),
                    'ends_at' => now()->addDay(),
                ],
            ];
        }

        foreach ($invalidRows as [$table, $row]) {
            try {
                DB::table($table)->insert($row + [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->fail("Foreign key pada tabel {$table} seharusnya menolak data tidak valid.");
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
     * SQLite ignores foreign keys added to an existing table by Laravel.
     */
    private function supportsAlterTableForeignKeys(): bool
    {
        return DB::getDriverName() !== 'sqlite';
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
            'name' => 'Uji Voting',
            'email' => Str::uuid()->toString().'@example.test',
            'password' => 'rahasia',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createDiscussion(int $userId): int
    {
        return DB::table('discussions')->insertGetId([
            'user_id' => $userId,
            'title' => 'Diskusi Voting Uji',
            'description' => 'Diskusi untuk pengujian voting.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createVoting(?int $discussionId = null, array $attributes = []): int
    {
        return DB::table('votings')->insertGetId(array_merge([
            'discussion_id' => $discussionId,
            'title' => 'Voting Uji',
            'question' => 'Apakah setuju?',
            'starts_at' => now(),
            'ends_at' => now()->addDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createOption(int $votingId, array $attributes = []): int
    {
        return DB::table('voting_options')->insertGetId(array_merge([
            'voting_id' => $votingId,
            'name' => 'Pilihan '.Str::random(8),
            'description' => 'Deskripsi pilihan untuk pengujian.',
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }
}
