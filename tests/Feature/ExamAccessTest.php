<?php

namespace Tests\Feature;

use App\Http\Middleware\ExaminerMiddleware;
use App\Models\User;
use App\Services\ExaminerAccess;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** A revoked examiner is refused by the examiner area; restoring lets them in again; other roles stay signed in. */
class ExamAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Event::fake();   // signing in would write to the system log
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('users', fn (Blueprint $t) => [$t->id(), $t->string('name')->nullable(), $t->string('email')->nullable(), $t->string('password')->nullable(), $t->integer('user_type')->default(9), $t->string('remember_token')->nullable()]);
        Schema::create('user_roles', fn (Blueprint $t) => [$t->id(), $t->integer('user_id'), $t->integer('role_type'), $t->boolean('is_active')->default(true), $t->timestamps()]);
        DB::table('users')->insert([['id' => 1, 'name' => 'Only Examiner'], ['id' => 2, 'name' => 'Fellow Too']]);
        DB::table('user_roles')->insert([['user_id' => 1, 'role_type' => 9], ['user_id' => 2, 'role_type' => 9], ['user_id' => 2, 'role_type' => 7]]);
    }

    private function visit(int $userId, bool $json = false)
    {
        $this->flushSession();
        session(['active_role' => 9]);
        Auth::login(User::find($userId));
        $request = Request::create('/examiner/general_surgery', 'GET', [], [], [], $json ? ['HTTP_ACCEPT' => 'application/json'] : []);

        return app(ExaminerMiddleware::class)->handle($request, fn () => response('in'));
    }

    private function revoke(int $userId): void
    {
        if (! Schema::hasTable(ExaminerAccess::TABLE)) {
            Schema::create(ExaminerAccess::TABLE, fn (Blueprint $t) => [$t->id(), $t->integer('user_id'), $t->integer('examiner_id')->nullable(), $t->timestamp('revoked_at')->nullable(), $t->timestamp('restored_at')->nullable()]);
        }
        DB::table(ExaminerAccess::TABLE)->insert(['user_id' => $userId, 'revoked_at' => now()]);
    }

    public function test_an_examiner_is_let_in_until_revoked_and_again_once_restored(): void
    {
        $this->assertSame('in', $this->visit(1)->getContent(), 'no revocation table yet');
        $this->revoke(1);

        $response = $this->visit(1);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(ExaminerAccess::MESSAGE, session('error'));
        $this->assertFalse(Auth::check(), 'signed out: examiner is their only role');
        $this->assertSame(9, session('pending_role'), 'the sign-in form shows next, with the message');
        $this->assertSame(403, $this->visit(1, true)->getStatusCode(), 'a saved mark being sent is refused');
        $this->assertSame('in', $this->visit(2)->getContent(), 'someone else is not affected');

        DB::table(ExaminerAccess::TABLE)->update(['restored_at' => now()]);
        $this->assertSame('in', $this->visit(1)->getContent());
    }

    public function test_someone_with_another_role_stays_signed_in_with_it(): void
    {
        $this->revoke(2);

        $response = $this->visit(2);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringEndsWith('fellow/dashboard', $response->headers->get('Location'));
        $this->assertTrue(Auth::check());
        $this->assertSame(7, session('active_role'));
        $this->assertSame([9, 7], DB::table('user_roles')->where('user_id', 2)->where('is_active', 1)->pluck('role_type')->map(fn ($r) => (int) $r)->all(), 'roles are untouched');
    }

    public function test_an_admin_viewing_as_a_revoked_examiner_can_still_look(): void
    {
        $this->revoke(1);
        session(['active_role' => 9, 'impersonator_id' => 99]);
        Auth::login(User::find(1));

        $this->assertSame('in', app(ExaminerMiddleware::class)->handle(Request::create('/examiner/results'), fn () => response('in'))->getContent());
    }
}
