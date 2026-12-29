<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

class ContactTextStatusTest extends TestCase
{
    use DatabaseTransactions, CreatesNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNursery();
        $this->child->forceFill([
            'parent_phone' => '+447700900001', 'parent_receives_text_messages' => true,
            'emergency_contact_name' => 'Aunt', 'emergency_contact_phone' => '+447700900002', 'emergency_contact_receives_text_messages' => true,
            'parent_guardian_details' => ['mother_name' => 'Mum', 'mother_mobile' => '07700900003', 'father_name' => 'Dad', 'father_mobile' => '07700900004'],
        ])->save();
    }

    public function test_unanswered_guardian_contacts_receive_texts_and_are_not_flagged()
    {
        $this->assertSame([], $this->child->fresh()->noTextContacts());
        $this->actingAsOwner();
        $values = $this->getJson('/api/v1/children/form?id=' . $this->child->id)->assertOk()->json('data.values.parent_guardian_details');
        $this->assertTrue($values['mother_receives_text_messages']);
        $this->assertTrue($values['guardian_receives_text_messages']);
        $this->getJson('/api/v1/children')->assertJsonPath('data.items.0.text_message_flag', false);
    }

    public function test_app_marks_a_mother_as_not_receiving_texts_and_the_list_flags_her()
    {
        $this->actingAsOwner();
        $this->putJson('/api/v1/children/' . $this->child->id, [
            'parent_guardian_details' => ['mother_name' => 'Mum', 'mother_mobile' => '07700900003', 'mother_receives_text_messages' => false, 'father_name' => 'Dad', 'father_mobile' => '07700900004', 'father_receives_text_messages' => true],
        ])->assertOk()
            ->assertJsonPath('data.text_message_flag', true)
            ->assertJsonPath('data.text_contacts.1.relationship', 'Mother')
            ->assertJsonPath('data.text_contacts.1.receives_texts', false)
            ->assertJsonPath('data.text_contacts.2.receives_texts', true);
        $this->assertSame('0', $this->child->fresh()->parent_guardian_details['mother_receives_text_messages']);

        $this->getJson('/api/v1/children?text_message_status=opted_out')->assertOk()
            ->assertJsonPath('data.flagged_text_message_contacts', 1)
            ->assertJsonPath('data.items.0.id', $this->child->id);

        $this->getJson('/api/v1/children/no-text-contacts')->assertOk()
            ->assertJsonCount(1, 'data.contacts')
            ->assertJsonPath('data.contacts.0.relationship', 'Mother')
            ->assertJsonPath('data.contacts.0.phone', '07700900003');

        $pdf = $this->get('/api/v1/exports/no-text-contacts.pdf')->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
    }

    public function test_website_lists_prints_and_downloads_contacts_not_receiving_texts()
    {
        $this->child->forceFill([
            'emergency_contact_receives_text_messages' => false,
            'parent_guardian_details' => ['father_name' => 'Dad', 'father_mobile' => '07700900004', 'father_receives_text_messages' => '0', 'guardian_mobile' => '', 'guardian_receives_text_messages' => '0'],
        ])->save();
        $this->actingAs($this->owner, 'web');

        $this->get(route('children.index'))->assertOk()
            ->assertSee('Contacts not receiving texts (2)')
            ->assertSee(route('reports.child-logs.index', ['child_id' => $this->child->id]), false)
            ->assertSee('Does not receive texts');

        // A guardian without a phone is never listed.
        $this->get(route('children.no-text-contacts'))->assertOk()
            ->assertSee('Father')->assertSee('07700900004')
            ->assertSee('Emergency contact')->assertSee('+447700900002')
            ->assertDontSee('Guardian</td>', false)
            ->assertSee('Download PDF')->assertSee('Print');

        $csv = $this->get(route('children.no-text-contacts.csv'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Father,Dad,07700900004', $csv);
        $pdf = $this->get(route('children.no-text-contacts.pdf'))->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));

        $flaggedCsv = $this->get(route('children.export.csv', ['text_message_status' => 'opted_out', 'columns' => ['child', 'father_mobile']]))->assertOk()->streamedContent();
        $this->assertStringContainsString('07700900004 (does not receive texts)', $flaggedCsv);
    }

    public function test_daily_log_is_its_own_menu_entry_after_staff()
    {
        $this->actingAs($this->owner, 'web');
        $html = $this->get(route('children.index'))->assertOk()->getContent();

        $children = strpos($html, 'title="Children"');
        $staff = strpos($html, 'title="Staff"');
        $log = strpos($html, 'title="Daily Log"');
        $learning = strpos($html, 'title="Learning"');
        $this->assertTrue($children < $staff && $staff < $log && $log < $learning, 'Daily Log sits between Staff and Learning in the menu.');
    }
}
