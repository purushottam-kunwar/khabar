<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IssueApiTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_issues_a_token_for_the_configured_admin(): void
    {
        $admin = User::factory()->create(['email' => config('khabar.admin.email')]);

        $this->artisan('api:token', ['name' => 'frontend'])
            ->assertExitCode(0);

        $this->assertSame(1, $admin->tokens()->count());
        $this->assertSame('frontend', $admin->tokens()->first()->name);
    }

    public function test_the_token_only_carries_the_preview_ability_by_default(): void
    {
        User::factory()->create(['email' => config('khabar.admin.email')]);

        $this->artisan('api:token', ['name' => 'frontend'])->assertExitCode(0);

        $this->assertSame(
            ['articles:preview'],
            User::first()->tokens()->first()->abilities,
        );
    }

    public function test_it_fails_clearly_when_the_user_does_not_exist(): void
    {
        $this->artisan('api:token', ['name' => 'frontend', '--email' => 'nobody@example.com'])
            ->expectsOutputToContain('No user with email [nobody@example.com]')
            ->assertExitCode(1);
    }
}
