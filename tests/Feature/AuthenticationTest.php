<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;
    public function test_guest_is_redirected_to_login(): void { $this->get('/')->assertRedirect('/login'); }
    public function test_user_can_login(): void { $u=User::factory()->create(['password'=>'secret123','is_active'=>true]); $this->post('/login',['email'=>$u->email,'password'=>'secret123'])->assertRedirect('/'); }
    public function test_authenticated_user_can_change_password(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->actingAs($user)->post(route('password.change.update'), [
            'current_password' => 'secret123',
            'password' => 'new-secret123',
            'password_confirmation' => 'new-secret123',
        ])->assertSessionHas('success');

        $this->assertTrue(Hash::check('new-secret123', $user->fresh()->password));
    }

    public function test_change_password_rejects_an_incorrect_current_password(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        $this->actingAs($user)->post(route('password.change.update'), [
            'current_password' => 'not-the-current-password',
            'password' => 'new-secret123',
            'password_confirmation' => 'new-secret123',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('secret123', $user->fresh()->password));
    }
}
