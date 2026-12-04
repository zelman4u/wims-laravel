<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_request_a_password_reset_link(): void
    {
        Notification::fake();
        $user = User::factory()->create(['is_active' => true]);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_inactive_user_does_not_receive_a_password_reset_link(): void
    {
        Notification::fake();
        $user = User::factory()->create(['is_active' => false]);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_president_cannot_access_maintenance_complaints_even_with_a_legacy_access_flag(): void
    {
        $president = User::factory()->create(['role' => 'president']);
        \App\Support\ModuleAccess::ensureFor($president);
        \Illuminate\Support\Facades\DB::table('user_access')->where('user_id', $president->id)->update(['maintenance_complaints' => true]);

        $this->actingAs($president)->get(route('complaints.index'))->assertForbidden();
    }
}
