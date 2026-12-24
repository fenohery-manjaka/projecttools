<?php

namespace Tests\Feature\Modules\Projects;

use App\Models\User;
use App\Modules\Projects\Enums\LeaveRequestStatus;
use App\Modules\Projects\Models\LeaveRequest;
use App\Modules\Projects\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Core\InteractsWithModules;
use Tests\TestCase;

class LeaveRequestTest extends TestCase
{
    use InteractsWithModules, RefreshDatabase;

    private User $manager;

    private User $contributor;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->manager = $this->userWithRole('Responsable');
        $this->contributor = $this->userWithRole('Contributeur');
        $this->project = Project::factory()->withMember($this->manager)->withMember($this->contributor)->create();
    }

    public function test_a_member_can_request_leave_and_edit_only_their_own_pending_dates(): void
    {
        $this->actingAs($this->contributor)
            ->post(route('projects.leave-requests.store', $this->project), [
                'starts_on' => '2027-01-10',
                'ends_on' => '2027-01-12',
                'description' => 'Congé familial',
            ])
            ->assertSessionHasNoErrors();

        $leaveRequest = LeaveRequest::query()->sole();
        $this->assertSame(LeaveRequestStatus::Pending, $leaveRequest->status);
        $this->assertSame($this->contributor->id, $leaveRequest->user_id);

        $this->patch(route('projects.leave-requests.update', $leaveRequest), [
            'starts_on' => '2027-01-11',
            'ends_on' => '2027-01-13',
            'description' => 'Dates mises à jour',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2027-01-11', $leaveRequest->fresh()?->starts_on->toDateString());
    }

    public function test_a_member_can_cancel_their_own_pending_leave_request(): void
    {
        $leaveRequest = LeaveRequest::factory()->for($this->project)->for($this->contributor, 'user')->create();

        $this->actingAs($this->contributor)
            ->delete(route('projects.leave-requests.destroy', $leaveRequest))
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($leaveRequest);
    }

    public function test_a_member_can_cancel_their_request_without_the_project_view_permission(): void
    {
        $member = User::factory()->create();
        $this->project->members()->attach($member);
        $leaveRequest = LeaveRequest::factory()->for($this->project)->for($member, 'user')->create();

        $this->actingAs($member)
            ->delete(route('projects.leave-requests.destroy', $leaveRequest))
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($leaveRequest);
    }

    public function test_a_member_cannot_cancel_an_approved_leave_request(): void
    {
        $leaveRequest = LeaveRequest::factory()
            ->for($this->project)
            ->for($this->contributor, 'user')
            ->approved()
            ->create();

        $this->actingAs($this->contributor)
            ->delete(route('projects.leave-requests.destroy', $leaveRequest))
            ->assertForbidden();

        $this->assertModelExists($leaveRequest);
    }

    public function test_a_team_manager_can_review_a_request_without_changing_its_dates(): void
    {
        $leaveRequest = LeaveRequest::factory()->for($this->project)->for($this->contributor, 'user')->create([
            'starts_on' => '2027-02-03',
            'ends_on' => '2027-02-05',
        ]);

        $this->actingAs($this->manager)
            ->patch(route('projects.leave-requests.review', $leaveRequest), [
                'status' => 'approved',
                'review_note' => 'Validé',
                'starts_on' => '2027-03-01',
            ])
            ->assertSessionHasNoErrors();

        $leaveRequest->refresh();
        $this->assertSame(LeaveRequestStatus::Approved, $leaveRequest->status);
        $this->assertSame('2027-02-03', $leaveRequest->starts_on->toDateString());
        $this->assertSame('2027-02-05', $leaveRequest->ends_on->toDateString());
    }

    public function test_a_contributor_cannot_review_another_members_request(): void
    {
        $leaveRequest = LeaveRequest::factory()->for($this->project)->for($this->manager, 'user')->create();

        $this->actingAs($this->contributor)
            ->patch(route('projects.leave-requests.review', $leaveRequest), ['status' => 'approved'])
            ->assertForbidden();

        $this->assertSame(LeaveRequestStatus::Pending, $leaveRequest->fresh()?->status);
    }

    public function test_reviewing_needs_the_permission_and_a_visible_project(): void
    {
        $reviewer = $this->userWithPermissions('projects.view', 'projects.review-leave');
        $leaveRequest = LeaveRequest::factory()->for($this->project)->for($this->contributor, 'user')->create();

        $this->assertFalse($reviewer->can('review', $leaveRequest));
        $this->actingAs($reviewer)
            ->patch(route('projects.leave-requests.review', $leaveRequest), ['status' => 'approved'])
            ->assertForbidden();

        $this->project->members()->attach($reviewer);

        $this->actingAs($reviewer)
            ->patch(route('projects.leave-requests.review', $leaveRequest), ['status' => 'approved'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();
        $this->assertSame(LeaveRequestStatus::Approved, $leaveRequest->fresh()?->status);
    }

    public function test_the_super_admin_reviews_the_requests_of_every_project(): void
    {
        $leaveRequest = LeaveRequest::factory()->for($this->project)->for($this->contributor, 'user')->create();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->patch(route('projects.leave-requests.review', $leaveRequest), ['status' => 'approved'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame(LeaveRequestStatus::Approved, $leaveRequest->fresh()?->status);
    }

    public function test_a_request_of_an_archived_project_can_no_longer_be_edited(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $this->project->members()->attach($admin);
        $this->project->forceFill(['archived_at' => now()])->save();

        foreach ([$this->contributor, $admin] as $author) {
            $leaveRequest = LeaveRequest::factory()->for($this->project)->for($author, 'user')->create(['description' => 'Motif de départ']);

            $this->actingAs($author)
                ->patch(route('projects.leave-requests.update', $leaveRequest), [
                    'starts_on' => '2027-05-10',
                    'ends_on' => '2027-05-12',
                    'description' => 'Motif changé',
                ])
                ->assertForbidden();
            $this->assertSame('Motif de départ', $leaveRequest->fresh()?->description);
        }

        $this->assertFalse($this->contributor->can('update', LeaveRequest::query()->whereBelongsTo($this->contributor)->sole()));
    }

    public function test_approving_a_request_notifies_the_reviewer_of_the_remaining_leave_balance(): void
    {
        LeaveRequest::factory()->for($this->project)->for($this->contributor, 'user')->approved()->create([
            'starts_on' => '2027-01-01',
            'ends_on' => '2027-01-04',
        ]);
        $leaveRequest = LeaveRequest::factory()->for($this->project)->for($this->contributor, 'user')->create([
            'starts_on' => '2027-02-10',
            'ends_on' => '2027-02-12',
        ]);

        $this->actingAs($this->manager)
            ->patch(route('projects.leave-requests.review', $leaveRequest), ['status' => 'approved'])
            ->assertInertiaFlash('toast.message', 'Demande de congé validée. Il reste 23 jours de congé à '.$this->contributor->name.' en 2027.');
    }

    public function test_a_manager_can_reject_a_members_request_with_a_note(): void
    {
        $leaveRequest = LeaveRequest::factory()->for($this->project)->for($this->contributor, 'user')->create();

        $this->actingAs($this->manager)
            ->patch(route('projects.leave-requests.review', $leaveRequest), [
                'status' => 'rejected',
                'review_note' => 'Période de livraison critique',
            ])
            ->assertSessionHasNoErrors();

        $leaveRequest->refresh();

        $this->assertSame(LeaveRequestStatus::Rejected, $leaveRequest->status);
        $this->assertSame($this->manager->id, $leaveRequest->reviewed_by);
        $this->assertSame('Période de livraison critique', $leaveRequest->review_note);
    }

    public function test_a_manager_cannot_review_their_own_leave_request(): void
    {
        $ownRequest = LeaveRequest::factory()->for($this->project)->for($this->manager, 'user')->create();

        $this->actingAs($this->manager)
            ->patch(route('projects.leave-requests.review', $ownRequest), ['status' => 'approved'])
            ->assertForbidden();
    }

    public function test_an_observer_cannot_review_a_leave_request(): void
    {
        $observer = $this->userWithRole('Observateur');
        $this->project->members()->attach($observer);
        $leaveRequest = LeaveRequest::factory()->for($this->project)->for($this->contributor, 'user')->create();

        $this->actingAs($observer)
            ->patch(route('projects.leave-requests.review', $leaveRequest), ['status' => 'approved'])
            ->assertForbidden();
    }

    public function test_a_member_cannot_edit_another_members_request_or_request_overlapping_leave(): void
    {
        $otherMembersRequest = LeaveRequest::factory()->for($this->project)->for($this->manager, 'user')->create([
            'starts_on' => '2027-04-10',
            'ends_on' => '2027-04-12',
        ]);
        LeaveRequest::factory()->for($this->project)->for($this->contributor, 'user')->create([
            'starts_on' => '2027-04-10',
            'ends_on' => '2027-04-12',
        ]);

        $this->actingAs($this->contributor)
            ->patch(route('projects.leave-requests.update', $otherMembersRequest), [
                'starts_on' => '2027-04-11',
                'ends_on' => '2027-04-13',
                'description' => 'Autre membre',
            ])
            ->assertForbidden();

        $this->post(route('projects.leave-requests.store', $this->project), [
            'starts_on' => '2027-04-11',
            'ends_on' => '2027-04-13',
            'description' => 'Chevauchement',
        ])->assertSessionHasErrors('starts_on');
    }

    public function test_a_user_without_leave_review_permission_cannot_review_a_request(): void
    {
        $outsider = $this->userWithPermissions('projects.view');
        $leaveRequest = LeaveRequest::factory()->for($this->project)->for($this->contributor, 'user')->create();

        $this->actingAs($outsider)
            ->patch(route('projects.leave-requests.review', $leaveRequest), ['status' => 'rejected'])
            ->assertForbidden();
    }
}
