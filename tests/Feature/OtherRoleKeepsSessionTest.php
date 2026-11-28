<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\ExaminerMiddleware;
use App\Http\Middleware\FellowMiddleware;
use App\Http\Middleware\TraineeMiddleWare;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * One browser has one session. A request for another role's page (a tab left open while an admin views the site as an
 * examiner, a background download) is refused without signing anyone out.
 */
class OtherRoleKeepsSessionTest extends TestCase
{
    // the file is AdminMiddleWare.php, the class AdminMiddleware: load it by file, as the production autoload map does
    private const AREAS = [1 => AdminMiddleware::class, 2 => TraineeMiddleWare::class, 7 => FellowMiddleware::class, 9 => ExaminerMiddleware::class];

    protected function setUp(): void
    {
        parent::setUp();
        require_once app_path('Http/Middleware/AdminMiddleWare.php');
        config(['session.driver' => 'array']);
    }

    private function signedInAs(int $active, array $holds): User
    {
        $user = new class extends User {
            public int $active = 0;
            public array $holds = [];
            public function hasRole($roleType) { return in_array((int) $roleType, $this->holds, true); }
            public function getActiveRole() { return $this->active; }
        };
        $user->forceFill(['id' => 1, 'user_type' => in_array(2, $holds, true) ? 2 : 1]);
        $user->active = $active;
        $user->holds = $holds;
        Auth::setUser($user);

        return $user;
    }

    private function visit(string $middleware, bool $background = false)
    {
        $request = Request::create('/some/page', 'GET', [], [], [], $background ? ['HTTP_ACCEPT' => 'application/json', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'] : ['HTTP_ACCEPT' => 'text/html']);

        return (new $middleware())->handle($request, fn () => response('ok'));
    }

    public function test_another_roles_page_is_refused_and_the_person_stays_signed_in(): void
    {
        foreach (self::AREAS as $role => $middleware) {
            $other = $role === 9 ? 1 : 9;

            $this->signedInAs($other, [$other]);
            $page = $this->visit($middleware);
            $this->assertTrue($page->isRedirection(), $middleware);
            $this->assertTrue(Auth::check(), "$middleware must not sign out on a page visit");

            $call = $this->visit($middleware, true);
            $this->assertSame(403, $call->getStatusCode(), $middleware);
            $this->assertTrue(Auth::check(), "$middleware must not sign out on a background call");
        }
    }

    public function test_the_right_role_gets_in(): void
    {
        foreach (self::AREAS as $role => $middleware) {
            $this->signedInAs($role, [$role]);
            $this->assertSame('ok', $this->visit($middleware)->getContent(), $middleware);
        }
    }

    public function test_a_session_set_to_a_role_it_does_not_hold_is_ended_so_it_cannot_loop(): void
    {
        $this->signedInAs(9, [7]);
        $this->assertTrue($this->visit(ExaminerMiddleware::class)->isRedirection());
        $this->assertFalse(Auth::check());
    }

    public function test_someone_not_signed_in_is_sent_to_the_login(): void
    {
        foreach (self::AREAS as $middleware) {
            $this->assertTrue($this->visit($middleware)->isRedirection(), $middleware);
        }
    }
}
