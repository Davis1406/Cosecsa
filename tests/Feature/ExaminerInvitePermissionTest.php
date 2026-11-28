<?php

namespace Tests\Feature;

use App\Http\Middleware\PermissionMiddleware;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/** The Examiners pages' "Add / send login" sets passwords, so looking people up to act and sending need examiners.manage. */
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

    public function test_acting_needs_manage(): void
    {
        foreach (['people', 'send'] as $action) {
            $this->assertTrue($this->run_as(['examiners.view'], 'POST', "/admin/exams/invite-examiners/$action")->isRedirection());
            $this->assertTrue($this->run_as(['lookups.manage'], 'POST', "/admin/exams/invite-examiners/$action")->isRedirection());
            $this->assertSame('ok', $this->run_as(['examiners.manage'], 'POST', "/admin/exams/invite-examiners/$action")->getContent());
        }
    }

    public function test_the_reading_calls_refuse_someone_who_can_only_view(): void
    {
        $user = new class extends User {
            public function hasPermission(string $key): bool { return $key === 'examiners.view'; }
            public function isSuperAdmin(): bool { return false; }
        };
        Auth::setUser($user);

        $controller = new \App\Http\Controllers\ExaminerInviteController($this->createMock(\App\Services\ApiClient::class));
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $controller->search(Request::create('/admin/exams/invite-examiners/search?q=ab'));
    }
}
