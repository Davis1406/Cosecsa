<?php

namespace Tests\Feature;

use App\Http\Middleware\PermissionMiddleware;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/** Confirm & Send Logins sets passwords, so checking and sending need examiners.manage. */
class ExaminerInvitePermissionTest extends TestCase
{
    private function run_as(array $permissions, string $method, string $uri)
    {
        $user = new class($permissions) extends User {
            public array $perms;
            public function __construct(array $perms = []) { $this->perms = $perms; }
            public function hasPermission(string $key): bool { return in_array($key, $this->perms, true); }
            public function isSuperAdmin(): bool { return false; }
        };
        Auth::setUser($user);

        return (new PermissionMiddleware())->handle(Request::create($uri, $method), fn () => response('ok'));
    }

    public function test_checking_and_sending_need_manage(): void
    {
        foreach (['check', 'send'] as $action) {
            $this->assertTrue($this->run_as(['examiners.view'], 'POST', "/admin/exams/invite-examiners/$action")->isRedirection());
            $this->assertTrue($this->run_as(['lookups.manage'], 'POST', "/admin/exams/invite-examiners/$action")->isRedirection());
            $this->assertSame('ok', $this->run_as(['examiners.manage'], 'POST', "/admin/exams/invite-examiners/$action")->getContent());
        }
    }
}
