<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\Family;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberCrudTest extends TestCase
{
    use RefreshDatabase;

    private Family $family;

    private User $owner;

    private User $relative;

    protected function setUp(): void
    {
        parent::setUp();

        $this->family = Family::factory()->create();
        $this->owner = User::factory()->owner($this->family)->create();
        $this->relative = User::factory()->familyUser($this->family)->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Rahima',
            'relation' => 'mother',
            'age' => 62,
            'color' => '#e11d48',
            'notes' => 'Allergic to penicillin',
        ];
    }

    private function freeBox(array $attributes = []): Device
    {
        return Device::factory()->create($attributes + ['family_id' => $this->family->id]);
    }

    // ---- list -----------------------------------------------------------------------------

    public function test_the_members_page_lists_own_members_with_their_boxes(): void
    {
        $mother = Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Rahima', 'relation' => 'mother']);
        Device::factory()->forMember($mother)->create(['serial' => 'SMMS-0001', 'slot_count' => 4]);
        Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Karim', 'type' => 'diabetic', 'diabetes_type' => 'type2']);
        Member::factory()->create(['family_id' => Family::factory()->create()->id, 'name' => 'Stranger']);

        $this->actingAs($this->owner)->get('/members')
            ->assertOk()
            ->assertSee('Rahima')
            ->assertSee('SMMS-0001 · 4 slots')
            ->assertSee('Karim')
            ->assertSee('Diabetic (type 2)')
            ->assertSee('No box yet')
            ->assertDontSee('Stranger');
    }

    public function test_the_members_menu_item_appears(): void
    {
        $this->actingAs($this->owner)->get('/dashboard')->assertOk()->assertSee(route('members.index'), false);
    }

    public function test_guests_and_the_company_cannot_open_member_pages(): void
    {
        $this->get('/members')->assertRedirect('/login');

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->get('/members')->assertForbidden();
        $this->post('/members', $this->payload())->assertForbidden();
    }

    // ---- create ---------------------------------------------------------------------------

    public function test_create_form_shows_colours_diabetes_fields_and_only_free_boxes_of_the_family(): void
    {
        $this->freeBox(['serial' => 'SMMS-0001', 'slot_count' => 4]);
        $taken = Member::factory()->create(['family_id' => $this->family->id]);
        Device::factory()->forMember($taken)->create(['serial' => 'SMMS-0002']);
        Device::factory()->create(['serial' => 'SMMS-0003']); // company stock, no family
        Device::factory()->create(['serial' => 'SMMS-0004', 'family_id' => Family::factory()->create()->id]);

        $this->actingAs($this->owner)->get('/members/create')
            ->assertOk()
            ->assertSee('Diabetic member')
            ->assertSee('name="glucose_low"', false)
            ->assertSee('name="diabetes_type"', false)
            ->assertSee('name="color"', false)
            ->assertSee('SMMS-0001 (4 compartments)')
            ->assertDontSee('SMMS-0002')
            ->assertDontSee('SMMS-0003')
            ->assertDontSee('SMMS-0004');
    }

    public function test_adding_a_general_member(): void
    {
        $this->actingAs($this->owner)->post('/members', $this->payload())->assertRedirect('/members');

        $member = Member::query()->sole();
        $this->assertSame($this->family->id, $member->family_id);
        $this->assertSame('Rahima', $member->name);
        $this->assertSame('mother', $member->relation);
        $this->assertSame(62, $member->age);
        $this->assertSame('#e11d48', $member->color);
        $this->assertSame('general', $member->type);
        $this->assertNull($member->diabetes_type);
        $this->assertSame(70, $member->glucose_low);
        $this->assertSame(180, $member->glucose_high);
        $this->assertTrue(ActivityLog::where('action', 'member.created')->where('family_id', $this->family->id)->exists());
    }

    public function test_the_family_always_comes_from_the_login_never_from_the_form(): void
    {
        $other = Family::factory()->create();

        $this->actingAs($this->relative)->post('/members', $this->payload(['family_id' => $other->id]))->assertRedirect('/members');

        $this->assertSame($this->family->id, Member::query()->sole()->family_id);
        $this->assertSame(0, Member::query()->where('family_id', $other->id)->count());
    }

    public function test_adding_a_diabetic_member_with_targets(): void
    {
        $this->actingAs($this->owner)->post('/members', $this->payload([
            'name' => 'Karim', 'diabetic' => '1', 'diabetes_type' => 'type2', 'glucose_low' => 80, 'glucose_high' => 160,
        ]))->assertRedirect('/members');

        $member = Member::query()->sole();
        $this->assertSame('diabetic', $member->type);
        $this->assertSame('type2', $member->diabetes_type);
        $this->assertSame(80, $member->glucose_low);
        $this->assertSame(160, $member->glucose_high);
        $this->assertTrue($this->family->hasDiabeticMember());
    }

    public function test_diabetic_members_get_default_targets_when_left_empty(): void
    {
        $this->actingAs($this->owner)->post('/members', $this->payload([
            'diabetic' => '1', 'diabetes_type' => 'type1', 'glucose_low' => '', 'glucose_high' => '',
        ]));

        $member = Member::query()->sole();
        $this->assertSame(70, $member->glucose_low);
        $this->assertSame(180, $member->glucose_high);
    }

    public function test_diabetes_details_are_ignored_for_a_general_member(): void
    {
        $this->actingAs($this->owner)->post('/members', $this->payload([
            'diabetes_type' => 'type2', 'glucose_low' => 90, 'glucose_high' => 150,
        ]));

        $member = Member::query()->sole();
        $this->assertSame('general', $member->type);
        $this->assertNull($member->diabetes_type);
        $this->assertSame(70, $member->glucose_low);
    }

    public function test_member_form_validates_with_friendly_messages(): void
    {
        $this->actingAs($this->owner)->post('/members', [])->assertSessionHasErrors(['name' => 'Please type the name.']);

        $this->post('/members', $this->payload(['age' => 200, 'color' => 'red']))
            ->assertSessionHasErrors(['age' => 'Please type an age between 0 and 120.', 'color' => 'Please pick one of the colours.']);

        $this->post('/members', $this->payload(['diabetic' => '1']))
            ->assertSessionHasErrors(['diabetes_type' => 'Please choose the type of diabetes.']);

        $this->post('/members', $this->payload(['diabetic' => '1', 'diabetes_type' => 'type2', 'glucose_low' => 120, 'glucose_high' => 110]))
            ->assertSessionHasErrors(['glucose_high' => 'The high target must be more than the low target.']);

        $this->post('/members', $this->payload(['diabetic' => '1', 'diabetes_type' => 'type2', 'glucose_low' => 10]))
            ->assertSessionHasErrors(['glucose_low' => 'The low target should be between 40 and 120 mg/dL.']);

        $this->assertSame(0, Member::query()->count());
    }

    // ---- boxes ----------------------------------------------------------------------------

    public function test_a_free_box_can_be_given_when_adding_a_member(): void
    {
        $box = $this->freeBox(['serial' => 'SMMS-0001']);
        $version = $box->schedule_version;

        $this->actingAs($this->owner)->post('/members', $this->payload(['device_id' => $box->id]))->assertRedirect('/members');

        $member = Member::query()->sole();
        $box->refresh();
        $this->assertSame($member->id, $box->member_id);
        $this->assertGreaterThan($version, $box->schedule_version, 'the box must learn about its new member');
        $this->assertTrue(ActivityLog::where('action', 'device.assigned')->exists());
    }

    public function test_a_box_of_another_family_or_the_company_stock_cannot_be_given(): void
    {
        $foreign = Device::factory()->create(['family_id' => Family::factory()->create()->id]);
        $stock = Device::factory()->create();

        $this->actingAs($this->owner)->post('/members', $this->payload(['device_id' => $foreign->id]))->assertSessionHasErrors('device_id');
        $this->post('/members', $this->payload(['device_id' => $stock->id]))->assertSessionHasErrors('device_id');

        $this->assertSame(0, Member::query()->count());
        $this->assertNull($foreign->fresh()->member_id);
        $this->assertNull($stock->fresh()->member_id);
    }

    public function test_a_box_that_belongs_to_someone_else_cannot_be_taken(): void
    {
        $other = Member::factory()->create(['family_id' => $this->family->id]);
        $box = Device::factory()->forMember($other)->create();

        $this->actingAs($this->owner)->post('/members', $this->payload(['device_id' => $box->id]))
            ->assertSessionHasErrors(['device_id' => 'That box already belongs to another member.']);

        $this->assertSame($other->id, $box->fresh()->member_id);
    }

    public function test_the_owner_can_swap_a_members_box_and_take_it_away(): void
    {
        $member = Member::factory()->create(['family_id' => $this->family->id]);
        $old = Device::factory()->forMember($member)->create(['serial' => 'SMMS-0001']);
        $new = $this->freeBox(['serial' => 'SMMS-0002']);

        $this->actingAs($this->owner)->get("/members/{$member->id}/edit")
            ->assertOk()->assertSee('SMMS-0001')->assertSee('SMMS-0002');

        $this->put("/members/{$member->id}", $this->payload(['device_id' => $new->id]))->assertRedirect('/members');
        $this->assertNull($old->fresh()->member_id);
        $this->assertSame($member->id, $new->fresh()->member_id);

        $this->put("/members/{$member->id}", $this->payload(['device_id' => '']))->assertRedirect('/members');
        $this->assertNull($new->fresh()->member_id);
        $this->assertSame($this->family->id, $new->fresh()->family_id, 'the box stays with the family');
    }

    public function test_a_relative_can_give_a_free_box_but_not_take_one_away_or_swap_it(): void
    {
        $member = Member::factory()->create(['family_id' => $this->family->id]);
        $freeBox = $this->freeBox(['serial' => 'SMMS-0001']);

        // gives a box to a member who has none: allowed
        $this->actingAs($this->relative)->put("/members/{$member->id}", $this->payload(['device_id' => $freeBox->id]))->assertRedirect('/members');
        $this->assertSame($member->id, $freeBox->fresh()->member_id);

        // removing it: refused, and nothing else is changed
        $this->put("/members/{$member->id}", $this->payload(['name' => 'Changed', 'device_id' => '']))->assertForbidden();
        $this->assertSame($member->id, $freeBox->fresh()->member_id);
        $this->assertNotSame('Changed', $member->fresh()->name, 'the name change must roll back with the refused box change');

        // swapping it: refused
        $second = $this->freeBox(['serial' => 'SMMS-0002']);
        $this->put("/members/{$member->id}", $this->payload(['device_id' => $second->id]))->assertForbidden();
        $this->assertSame($member->id, $freeBox->fresh()->member_id);
        $this->assertNull($second->fresh()->member_id);
    }

    public function test_saving_without_touching_the_box_keeps_it_and_does_not_bump_the_version(): void
    {
        $member = Member::factory()->create(['family_id' => $this->family->id]);
        $box = Device::factory()->forMember($member)->create();
        $version = $box->fresh()->schedule_version;

        $this->actingAs($this->relative)->put("/members/{$member->id}", $this->payload(['device_id' => $box->id]))->assertRedirect('/members');

        $this->assertSame($member->id, $box->fresh()->member_id);
        $this->assertSame($version, $box->fresh()->schedule_version);
    }

    // ---- edit -----------------------------------------------------------------------------

    public function test_editing_a_member(): void
    {
        $member = Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Old', 'color' => '#006699']);

        $this->actingAs($this->relative)->get("/members/{$member->id}/edit")->assertOk()->assertSee('value="Old"', false);

        $this->put("/members/{$member->id}", $this->payload(['name' => 'Rahima Begum', 'color' => '#16a34a', 'age' => 63]))->assertRedirect('/members');

        $member->refresh();
        $this->assertSame('Rahima Begum', $member->name);
        $this->assertSame('#16a34a', $member->color);
        $this->assertSame(63, $member->age);
    }

    public function test_a_custom_colour_survives_editing(): void
    {
        $member = Member::factory()->create(['family_id' => $this->family->id, 'color' => '#123abc']);

        $this->actingAs($this->owner)->get("/members/{$member->id}/edit")->assertSee('value="#123abc"', false);
    }

    public function test_switching_a_member_to_diabetic_and_back_keeps_the_targets(): void
    {
        $member = Member::factory()->create(['family_id' => $this->family->id]);

        $this->actingAs($this->owner)->put("/members/{$member->id}", $this->payload([
            'diabetic' => '1', 'diabetes_type' => 'type1', 'glucose_low' => 85, 'glucose_high' => 170,
        ]));
        $this->assertTrue($member->fresh()->isDiabetic());

        $this->put("/members/{$member->id}", $this->payload());
        $member->refresh();
        $this->assertFalse($member->isDiabetic());
        $this->assertNull($member->diabetes_type);
        $this->assertSame(85, $member->glucose_low);
        $this->assertSame(170, $member->glucose_high);
    }

    // ---- other families -------------------------------------------------------------------

    public function test_another_familys_member_gives_a_403_page_for_every_action(): void
    {
        $stranger = Member::factory()->create(['family_id' => Family::factory()->create()->id, 'name' => 'Stranger']);

        $this->actingAs($this->owner)->get("/members/{$stranger->id}/edit")
            ->assertForbidden()->assertSee('You cannot open this page');
        $this->put("/members/{$stranger->id}", $this->payload(['name' => 'Hacked']))->assertForbidden();
        $this->delete("/members/{$stranger->id}")->assertForbidden();

        $this->assertSame('Stranger', $stranger->fresh()->name);
    }

    // ---- delete ---------------------------------------------------------------------------

    public function test_the_owner_can_remove_a_member_with_everything_attached(): void
    {
        $member = Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Rahima']);
        $box = Device::factory()->forMember($member)->create();
        $medicine = Medicine::factory()->create(['member_id' => $member->id, 'slot' => 1]);
        Schedule::factory()->create(['medicine_id' => $medicine->id, 'member_id' => $member->id]);
        $version = $box->fresh()->schedule_version;

        $this->actingAs($this->owner)->delete("/members/{$member->id}")
            ->assertRedirect('/members')
            ->assertSessionHas('success');

        $this->assertNull(Member::query()->find($member->id));
        $this->assertSame(0, Medicine::query()->count());
        $this->assertSame(0, Schedule::query()->count());

        $box->refresh();
        $this->assertNull($box->member_id);
        $this->assertSame($this->family->id, $box->family_id, 'the box stays with the family');
        $this->assertGreaterThan($version, $box->schedule_version);
        $this->assertTrue(ActivityLog::where('action', 'member.deleted')->where('family_id', $this->family->id)->exists());
    }

    public function test_a_relative_cannot_remove_a_member_and_sees_no_button(): void
    {
        $member = Member::factory()->create(['family_id' => $this->family->id, 'name' => 'Rahima']);

        $this->actingAs($this->relative)->delete("/members/{$member->id}")->assertForbidden();
        $this->assertNotNull($member->fresh());

        $this->get('/members')->assertOk()->assertSee('Edit')->assertDontSee('Remove');
        $this->actingAs($this->owner)->get('/members')->assertSee('Remove');
    }

    public function test_the_removed_members_box_can_be_given_to_a_new_member(): void
    {
        $member = Member::factory()->create(['family_id' => $this->family->id]);
        $box = Device::factory()->forMember($member)->create();

        $this->actingAs($this->owner)->delete("/members/{$member->id}");
        $this->post('/members', $this->payload(['name' => 'Newcomer', 'device_id' => $box->id]))->assertRedirect('/members');

        $this->assertSame(Member::query()->where('name', 'Newcomer')->value('id'), $box->fresh()->member_id);
    }
}
