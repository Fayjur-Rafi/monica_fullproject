<?php

namespace Tests\Feature\Api;

use App\Models\Contact;
use App\Models\User;
use App\Models\Vault;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_mark_a_contact_as_favorite(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
        ]);

        $response = $this->postJson('/api/contacts/'.$contact->id.'/favorite');

        $response->assertOk();
        $response->assertJsonPath('is_favorite', true);
        $this->assertTrue($contact->fresh()->is_favorite);
    }

    public function test_update_a_personal_note(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        $contact = Contact::factory()->create([
            'vault_id' => $vault->id,
            'personal_note' => null,
        ]);

        $response = $this->putJson('/api/contacts/'.$contact->id.'/note', [
            'personal_note' => 'Keep in touch every Thursday',
        ]);

        $response->assertOk();
        $response->assertJsonPath('personal_note', 'Keep in touch every Thursday');
        $this->assertSame('Keep in touch every Thursday', $contact->fresh()->personal_note);
    }

    public function test_filter_contacts_using_favorite_query_parameter(): void
    {
        $user = $this->createUser();
        $vault = $this->createVault($user->account);
        Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => true,
            'first_name' => 'John',
        ]);
        Contact::factory()->create([
            'vault_id' => $vault->id,
            'is_favorite' => false,
            'first_name' => 'Jane',
        ]);

        $response = $this->getJson('/api/contacts?favorite=1');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonFragment(['first_name' => 'John']);
    }
}
