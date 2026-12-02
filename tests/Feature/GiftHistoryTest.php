<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GiftHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_year_view_returns_all_accessible_records_in_date_order(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $recipient = $this->postJson('/api/recipients', ['name' => '家族A', 'relationship' => '家族'])
            ->assertCreated()->json('id');
        $history = "/api/recipients/{$recipient}/gifts";
        $ids = [];
        foreach ([
            ['2024-11-21', 'given'],
            ['2025-12-31', 'given'],
            ['2025-01-01', 'received'],
            ['2023-01-05', 'given'],
            ['2025-12-31', 'received'],
            ['2024-01-01', 'given'],
        ] as $index => [$date, $direction]) {
            $ids[] = $this->postJson($history, [
                'name' => 'テストの贈り物'.($index + 1),
                'gifted_on' => $date,
                'giver' => '家族A',
                'direction' => $direction,
            ])->assertCreated()->json('id');
        }
        $otherRecipient = $this->postJson('/api/recipients', ['name' => '友人B', 'relationship' => '友人'])
            ->assertCreated()->json('id');
        $otherGift = $this->postJson("/api/recipients/{$otherRecipient}/gifts", [
            'name' => '別の相手への贈り物', 'gifted_on' => '2025-12-01', 'giver' => '自分',
        ])->assertCreated()->json('id');

        $this->actingAs(User::factory()->create());
        $privateRecipient = $this->postJson('/api/recipients', ['name' => '別の家族', 'relationship' => '家族'])
            ->assertCreated()->json('id');
        $this->postJson("/api/recipients/{$privateRecipient}/gifts", [
            'name' => '別会員の記録', 'gifted_on' => '2025-12-31', 'giver' => '自分',
        ])->assertCreated();

        $this->actingAs($owner);
        $this->getJson('/api/gifts?view=year')->assertOk()
            ->assertJsonPath('data.*.id', [$ids[4], $ids[1], $otherGift, $ids[2], $ids[0], $ids[5], $ids[3]])
            ->assertJsonPath('data.0.recipient.name', '家族A')
            ->assertJsonMissingPath('current_page');
        $this->getJson($history.'?view=year')->assertOk()
            ->assertJsonPath('data.*.id', [$ids[4], $ids[1], $ids[2], $ids[0], $ids[5], $ids[3]]);
        $this->getJson($history.'?view=year&direction=received')->assertOk()
            ->assertJsonPath('data.*.id', [$ids[4], $ids[2]]);
        $this->getJson('/api/gifts?view=year&direction=given')->assertOk()
            ->assertJsonPath('data.*.id', [$ids[1], $otherGift, $ids[0], $ids[5], $ids[3]]);
        $this->getJson($history.'?page=2')->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('data.*.id', [$ids[3]]);
    }
}
