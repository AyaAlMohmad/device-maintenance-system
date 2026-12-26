<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Comment;
use App\Models\Device;
use App\Models\Fault;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\CommentAdded;
use App\Notifications\NotificationMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CommentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_commenting_on_a_fault_notifies_admins_and_those_involved_but_not_the_author(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $reporter = User::factory()->create();
        $technician = User::factory()->technician()->create();
        $bystander = User::factory()->technician()->create();
        $fault = Fault::factory()->assignedTo($technician)->create(['reported_by' => $reporter->id]);
        $fault->device->lab->update(['supervisor_id' => $reporter->id]);

        $this->actingAs($technician)
            ->post(route('faults.comments.store', $fault), ['body' => 'Waiting for a spare part.'])
            ->assertRedirect(route('faults.show', $fault))
            ->assertSessionHas('success', 'The comment was added.');

        $comment = $fault->comments()->sole();

        $this->assertSame('Waiting for a spare part.', $comment->body);
        $this->assertSame($technician->id, $comment->user_id);
        Notification::assertSentTo([$admin, $reporter], CommentAdded::class);
        Notification::assertNotSentTo([$technician, $bystander], CommentAdded::class);
    }

    public function test_commenting_on_a_maintenance_stores_a_notification_linking_to_it(): void
    {
        $technician = User::factory()->technician()->create(['name' => 'Sami']);
        $admin = User::factory()->admin()->create();
        $maintenance = Maintenance::factory()
            ->for(Device::factory()->create(['name' => 'PC-07']))
            ->create(['technician_id' => $technician->id]);

        $this->actingAs($technician)
            ->post(route('maintenances.comments.store', $maintenance), ['body' => 'Done tomorrow.'])
            ->assertRedirect(route('maintenances.show', $maintenance));

        $this->assertSame('Done tomorrow.', $maintenance->comments()->sole()->body);
        $data = $admin->notifications()->sole()->data;
        $this->assertSame('Sami commented on a maintenance of PC-07.', NotificationMessage::render($data));
        $this->assertSame(route('maintenances.show', $maintenance, false), $data['url']);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_comment_body_is_required(): void
    {
        $fault = Fault::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('faults.comments.store', $fault), ['body' => ''])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_guest_cannot_comment(): void
    {
        $fault = Fault::factory()->create();

        $this->post(route('faults.comments.store', $fault), ['body' => 'Hi'])->assertRedirect(route('login'));

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_author_deletes_their_own_comment(): void
    {
        $author = User::factory()->technician()->create();
        $fault = Fault::factory()->assignedTo($author)->create();
        $comment = $this->commentOn($fault, $author);

        $this->actingAs($author)
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect(route('faults.show', $fault))
            ->assertSessionHas('success', 'The comment was deleted.');

        $this->assertModelMissing($comment);
    }

    public function test_admin_deletes_any_comment(): void
    {
        $maintenance = Maintenance::factory()->create();
        $comment = $this->commentOn($maintenance, User::factory()->create());

        $this->actingAs(User::factory()->admin()->create())
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect(route('maintenances.show', $maintenance));

        $this->assertModelMissing($comment);
    }

    public function test_user_is_forbidden_from_deleting_another_users_comment(): void
    {
        $comment = $this->commentOn(Fault::factory()->create(), User::factory()->create());
        $supervisor = User::factory()->supervisor()->create();
        $comment->commentable->device->lab->update(['supervisor_id' => $supervisor->id]);

        $this->actingAs($supervisor)
            ->delete(route('comments.destroy', $comment))
            ->assertForbidden();

        $this->assertModelExists($comment);
    }

    private function commentOn(Fault|Maintenance $commentable, User $author): Comment
    {
        return $commentable->comments()->create(['user_id' => $author->id, 'body' => 'Note']);
    }
}
