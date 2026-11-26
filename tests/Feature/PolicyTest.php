<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Family;
use App\Models\GlucoseReading;
use App\Models\Medicine;
use App\Models\Member;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PolicyTest extends TestCase
{
    use RefreshDatabase;

    private Family $family;

    private Family $otherFamily;

    private User $owner;

    private User $relative;

    private User $outsider;

    private Member $member;

    private Member $otherMember;

    protected function setUp(): void
    {
        parent::setUp();

        $this->family = Family::factory()->create();
        $this->otherFamily = Family::factory()->create();
        $this->owner = User::factory()->owner($this->family)->create();
        $this->relative = User::factory()->familyUser($this->family)->create();
        $this->outsider = User::factory()->owner($this->otherFamily)->create();
        $this->member = Member::factory()->create(['family_id' => $this->family->id]);
        $this->otherMember = Member::factory()->create(['family_id' => $this->otherFamily->id]);
    }

    public function test_member_policy_is_limited_to_own_family(): void
    {
        $this->assertTrue($this->owner->can('view', $this->member));
        $this->assertTrue($this->relative->can('view', $this->member));
        $this->assertTrue($this->relative->can('update', $this->member));

        $this->assertFalse($this->outsider->can('view', $this->member));
        $this->assertFalse($this->outsider->can('update', $this->member));
        $this->assertFalse($this->owner->can('view', $this->otherMember));
    }

    public function test_only_the_owner_can_delete_a_member(): void
    {
        $this->assertTrue($this->owner->can('delete', $this->member));
        $this->assertFalse($this->relative->can('delete', $this->member));
        $this->assertFalse($this->outsider->can('delete', $this->member));
    }

    public function test_device_policy_scopes_by_family_and_restricts_unassign_to_owner(): void
    {
        $device = Device::factory()->forMember($this->member)->create();

        $this->assertTrue($this->relative->can('view', $device));
        $this->assertTrue($this->relative->can('update', $device));
        $this->assertTrue($this->relative->can('assign', $device));
        $this->assertTrue($this->relative->can('test', $device));
        $this->assertFalse($this->relative->can('unassign', $device));

        $this->assertTrue($this->owner->can('unassign', $device));

        $this->assertFalse($this->outsider->can('view', $device));
        $this->assertFalse($this->outsider->can('update', $device));
        $this->assertFalse($this->outsider->can('unassign', $device));
    }

    public function test_unassigned_inventory_boxes_are_not_visible_to_families(): void
    {
        $inventory = Device::factory()->create();

        $this->assertFalse($this->owner->can('view', $inventory));
    }

    public function test_medicine_schedule_and_glucose_policies_follow_the_members_family(): void
    {
        $medicine = Medicine::factory()->create(['member_id' => $this->member->id]);
        $schedule = Schedule::factory()->create(['medicine_id' => $medicine->id, 'member_id' => $this->member->id]);
        $reading = GlucoseReading::factory()->create(['member_id' => $this->member->id]);

        foreach (['view', 'update', 'delete'] as $ability) {
            $this->assertTrue($this->relative->can($ability, $medicine), "medicine {$ability}");
            $this->assertTrue($this->relative->can($ability, $schedule), "schedule {$ability}");
            $this->assertTrue($this->relative->can($ability, $reading), "glucose {$ability}");

            $this->assertFalse($this->outsider->can($ability, $medicine), "outsider medicine {$ability}");
            $this->assertFalse($this->outsider->can($ability, $schedule), "outsider schedule {$ability}");
            $this->assertFalse($this->outsider->can($ability, $reading), "outsider glucose {$ability}");
        }

        $this->assertTrue($this->relative->can('create', [GlucoseReading::class, $this->member]));
        $this->assertFalse($this->relative->can('create', [GlucoseReading::class, $this->otherMember]));
    }

    public function test_super_admin_is_refused_on_every_family_data_policy(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $medicine = Medicine::factory()->create(['member_id' => $this->member->id]);
        $device = Device::factory()->forMember($this->member)->create();

        $this->assertFalse($admin->can('viewAny', Member::class));
        $this->assertFalse($admin->can('view', $this->member));
        $this->assertFalse($admin->can('delete', $this->member));
        $this->assertFalse($admin->can('view', $medicine));
        $this->assertFalse($admin->can('view', $device));
        $this->assertFalse($admin->can('viewAny', User::class));
    }

    public function test_family_login_policy_only_lets_the_owner_manage_relatives(): void
    {
        $otherRelative = User::factory()->familyUser($this->otherFamily)->create();

        $this->assertTrue($this->owner->can('viewAny', User::class));
        $this->assertTrue($this->owner->can('create', User::class));
        $this->assertTrue($this->owner->can('update', $this->relative));
        $this->assertTrue($this->owner->can('delete', $this->relative));

        // not the owner's own login, not another family
        $this->assertFalse($this->owner->can('update', $this->owner));
        $this->assertFalse($this->owner->can('update', $otherRelative));

        // relatives manage nothing
        $this->assertFalse($this->relative->can('viewAny', User::class));
        $this->assertFalse($this->relative->can('create', User::class));
        $this->assertFalse($this->relative->can('update', $this->relative));
        $this->assertFalse($this->relative->can('update', $this->owner));
    }

    public function test_gate_helper_matches_user_can(): void
    {
        $this->assertTrue(Gate::forUser($this->owner)->allows('view', $this->member));
        $this->assertTrue(Gate::forUser($this->outsider)->denies('view', $this->member));
    }

    public function test_other_familys_member_url_gives_a_403_page(): void
    {
        Route::middleware(['web', 'auth', 'active', 'must.change.password', 'can:view,member'])
            ->get('/_test/members/{member}', fn (Member $member) => 'member '.$member->name)
            ->name('test.members.show');

        $this->actingAs($this->relative)
            ->get('/_test/members/'.$this->member->id)
            ->assertOk()
            ->assertSee($this->member->name);

        $this->actingAs($this->relative)
            ->get('/_test/members/'.$this->otherMember->id)
            ->assertForbidden()
            ->assertSee('You cannot open this page');
    }
}
