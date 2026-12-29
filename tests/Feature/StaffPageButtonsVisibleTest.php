<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Feature\Api\V1\Concerns\CreatesNursery;
use Tests\TestCase;

/** The page hero is hidden site-wide, so staff page buttons must sit outside it. */
class StaffPageButtonsVisibleTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesNursery;

    public function test_staff_page_buttons_are_outside_the_hidden_hero()
    {
        $this->createNursery();
        $staff = $this->makeStaff();
        $this->actingAs($this->owner, 'web');

        $pages = [
            route('staff.index') => [route('staff.blank-form'), route('staff.create'), 'data-bs-target="#inviteStaffModal"'],
            route('staff.create') => [route('staff.blank-form'), route('staff.index')],
            route('staff.edit', $staff) => [route('staff.documents.index', $staff), route('staff.contract', $staff), route('staff.references', $staff), route('staff.profile.download', $staff)],
            route('staff.documents.index', $staff) => [route('staff.profile.download', $staff), route('staff.edit', $staff)],
            route('staff.references', $staff) => [route('staff.references.download', $staff), route('staff.documents.index', $staff)],
        ];

        foreach ($pages as $url => $needles) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame(1, preg_match('/<div class="page-hero">(.*?)<\/div>\s*<\/div>/s', $html, $hero), $url);
            $visible = str_replace($hero[0], '', $html);
            foreach ($needles as $needle) {
                $this->assertStringContainsString($needle, $visible, "{$url} hides {$needle}");
                $this->assertStringNotContainsString($needle, $hero[0], "{$url} still has {$needle} in the hero");
            }
        }
    }

    public function test_staff_file_pages_share_the_four_tabs()
    {
        $this->createNursery();
        $staff = $this->makeStaff();
        $this->actingAs($this->owner, 'web');

        $tabs = [
            'Profile' => route('staff.edit', $staff),
            'Certificates &amp; documents' => route('staff.documents.index', $staff),
            'Contract' => route('staff.contract', $staff),
            'References' => route('staff.references', $staff),
        ];
        foreach ($tabs as $label => $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('staff-file-tabs', $html, $url);
            // The page's own tab is the active one.
            $this->assertStringContainsString('active" aria-current="page" href="' . $url . '">' . $label . '</a>', $html, $url);
            foreach ($tabs as $otherUrl) {
                $this->assertStringContainsString('href="' . $otherUrl . '"', $html, $url);
            }
        }

        // Staff get the same tabs on their own file, except the confidential references.
        $this->actingAs($staff, 'web');
        $html = $this->get(route('staff.documents.index', $staff))->assertOk()->getContent();
        $this->assertStringContainsString('staff-file-tabs', $html);
        $this->assertStringContainsString('href="' . route('staff.my-profile') . '"', $html);
        $this->assertStringContainsString('href="' . route('staff.contract', $staff) . '"', $html);
        $this->assertStringNotContainsString('href="' . route('staff.references', $staff) . '"', $html);
    }

    public function test_blank_staff_form_prints_on_the_website_and_in_the_app()
    {
        $this->createNursery();
        $this->actingAs($this->owner, 'web');

        $pdf = $this->get(route('staff.blank-form'))->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringContainsString('new-staff-form.pdf', $pdf->headers->get('Content-Disposition'));

        $this->actingAsOwner();
        $this->get('/api/v1/exports/staff-blank-form.pdf')->assertOk();

        $this->actingAs($this->makeStaff(), 'web');
        $this->get(route('staff.blank-form'))->assertForbidden();
    }
}
