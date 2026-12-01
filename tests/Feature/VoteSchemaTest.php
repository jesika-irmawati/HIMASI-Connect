<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class VoteSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_votes_table_has_expected_schema(): void
    {
        $this->assertTrue(Schema::hasColumns('votes', [
            'id',
            'voting_id',
            'voting_option_id',
            'user_id',
            'created_at',
            'updated_at',
        ]));

        $this->assertColumnTypeIs('votes', 'voting_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('votes', 'voting_option_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('votes', 'user_id', ['integer', 'bigint']);
        $this->assertColumnTypeIs('votes', 'created_at', ['datetime', 'timestamp']);

        foreach (['voting_id', 'voting_option_id', 'user_id'] as $column) {
            $this->assertFalse(
                $this->column('votes', $column)['nullable'],
                "Kolom votes.{$column} tidak boleh nullable."
            );
        }

        $this->assertHasIndex('votes', ['user_id', 'voting_id'], true);
        $this->assertHasIndex('votes', ['voting_id', 'voting_option_id']);
        $this->assertForeignKey('votes', 'voting_id', 'votings', 'cascade');
        $this->assertForeignKey('votes', 'voting_option_id', 'voting_options', 'cascade');
        $this->assertForeignKey('votes', 'user_id', 'users', 'restrict');
    }

    public function test_duplicate_vote_for_same_user_and_voting_is_rejected(): void
    {
        $userId = $this->createUser();
        $votingId = $this->createVoting();
        $optionId = $this->createOption($votingId, ['name' => 'Setuju']);
        $otherOptionId = $this->createOption($votingId, ['name' => 'Tidak Setuju']);

        $this->createVote($votingId, $optionId, $userId);

        try {
            $this->createVote($votingId, $otherOptionId, $userId);
            $this->fail('Pengguna seharusnya hanya dapat memberikan satu suara per voting.');
        } catch (QueryException $exception) {
            $this->assertStringContainsStringIgnoringCase('unique', $exception->getMessage());
        }

        $this->assertSame(1, DB::table('votes')->where('user_id', $userId)->count());
        $this->assertDatabaseHas('votes', [
            'user_id' => $userId,
            'voting_id' => $votingId,
            'voting_option_id' => $optionId,
        ]);
    }

    public function test_user_can_vote_once_in_each_voting(): void
    {
        $userId = $this->createUser();
        $firstVotingId = $this->createVoting();
        $secondVotingId = $this->createVoting();

        $this->createVote(
            $firstVotingId,
            $this->createOption($firstVotingId, ['name' => 'Setuju']),
            $userId
        );
        $this->createVote(
            $secondVotingId,
            $this->createOption($secondVotingId, ['name' => 'Setuju']),
            $userId
        );

        $this->assertSame(2, DB::table('votes')->where('user_id', $userId)->count());
        $this->assertDatabaseHas('votes', ['user_id' => $userId, 'voting_id' => $firstVotingId]);
        $this->assertDatabaseHas('votes', ['user_id' => $userId, 'voting_id' => $secondVotingId]);
    }

    public function test_multiple_users_can_choose_the_same_option(): void
    {
        $votingId = $this->createVoting();
        $optionId = $this->createOption($votingId, ['name' => 'Setuju']);

        $this->createVote($votingId, $optionId, $this->createUser());
        $this->createVote($votingId, $optionId, $this->createUser());

        $this->assertSame(2, DB::table('votes')->where('voting_option_id', $optionId)->count());
    }

    public function test_deleting_voting_cascades_its_options_and_votes(): void
    {
        $votingId = $this->createVoting();
        $firstOptionId = $this->createOption($votingId, ['name' => 'Setuju']);
        $secondOptionId = $this->createOption($votingId, ['name' => 'Tidak Setuju']);
        $firstVoteId = $this->createVote($votingId, $firstOptionId, $this->createUser());
        $secondVoteId = $this->createVote($votingId, $secondOptionId, $this->createUser());

        DB::table('votings')->where('id', $votingId)->delete();

        $this->assertDatabaseMissing('votings', ['id' => $votingId]);

        foreach ([$firstOptionId, $secondOptionId] as $optionId) {
            $this->assertDatabaseMissing('voting_options', ['id' => $optionId]);
        }

        foreach ([$firstVoteId, $secondVoteId] as $voteId) {
            $this->assertDatabaseMissing('votes', ['id' => $voteId]);
        }
    }

    public function test_deleting_voting_option_cascades_only_its_votes(): void
    {
        $votingId = $this->createVoting();
        $deletedOptionId = $this->createOption($votingId, ['name' => 'Setuju']);
        $keptOptionId = $this->createOption($votingId, ['name' => 'Tidak Setuju']);
        $deletedVoteId = $this->createVote($votingId, $deletedOptionId, $this->createUser());
        $keptVoteId = $this->createVote($votingId, $keptOptionId, $this->createUser());

        DB::table('voting_options')->where('id', $deletedOptionId)->delete();

        $this->assertDatabaseMissing('voting_options', ['id' => $deletedOptionId]);
        $this->assertDatabaseMissing('votes', ['id' => $deletedVoteId]);
        $this->assertDatabaseHas('votes', ['id' => $keptVoteId]);
        $this->assertDatabaseHas('votings', ['id' => $votingId]);
    }

    public function test_user_with_vote_cannot_be_deleted(): void
    {
        $userId = $this->createUser();
        $votingId = $this->createVoting();
        $voteId = $this->createVote(
            $votingId,
            $this->createOption($votingId, ['name' => 'Setuju']),
            $userId
        );

        try {
            DB::table('users')->where('id', $userId)->delete();
            $this->fail('User yang memiliki suara seharusnya tidak dapat dihapus.');
        } catch (QueryException $exception) {
            $this->assertStringContainsStringIgnoringCase('foreign key', $exception->getMessage());
        }

        $this->assertDatabaseHas('users', ['id' => $userId]);
        $this->assertDatabaseHas('votes', ['id' => $voteId]);
    }

    public function test_invalid_foreign_keys_are_rejected(): void
    {
        $userId = $this->createUser();
        $votingId = $this->createVoting();
        $optionId = $this->createOption($votingId, ['name' => 'Setuju']);

        $invalidRows = [
            [
                'voting_id' => 999999,
                'voting_option_id' => $optionId,
                'user_id' => $userId,
            ],
            [
                'voting_id' => $votingId,
                'voting_option_id' => 999999,
                'user_id' => $userId,
            ],
            [
                'voting_id' => $votingId,
                'voting_option_id' => $optionId,
                'user_id' => 999999,
            ],
        ];

        foreach ($invalidRows as $row) {
            try {
                DB::table('votes')->insert($row + [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->fail('Foreign key pada tabel votes seharusnya menolak data tidak valid.');
            } catch (QueryException $exception) {
                $this->assertStringContainsStringIgnoringCase('foreign key', $exception->getMessage());
            }
        }

        $this->assertSame(0, DB::table('votes')->count());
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

    private function createVote(int $votingId, int $optionId, int $userId): int
    {
        return DB::table('votes')->insertGetId([
            'voting_id' => $votingId,
            'voting_option_id' => $optionId,
            'user_id' => $userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
