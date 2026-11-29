<?php

namespace Tests\Feature;

use App\Http\Controllers\ExamSetupController;
use App\Services\ApiClient;
use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Tests\TestCase;

/** Exams Settings lists a group's examiners under the exam of their own specialty. */
class ExamSetupExaminersTest extends TestCase
{
    private function api(array $body, int $status = 200): ExamSetupController
    {
        $api = $this->createMock(ApiClient::class);
        $api->method('get')->willReturn(new Response(new PsrResponse($status, ['Content-Type' => 'application/json'], json_encode($body))));

        return new ExamSetupController($api);
    }

    public function test_every_examiner_in_the_list_of_groups_says_which_exam_is_theirs(): void
    {
        $data = $this->api(['groups' => [['name' => 'A', 'examiners' => 3, 'examiner_list' => [
            ['name' => 'One', 'specialty' => 'FCS Paediatric Surgery'],
            ['name' => 'Two', 'specialty' => 'FCS Paediatric Orthopaedic Surgery'],
            ['name' => 'Three', 'specialty' => null],
        ]]]])->overview()->getData(true);

        $this->assertSame(['paediatric', 'paediatric_orthopaedics', null], array_column($data['groups'][0]['examiner_list'], 'exam'));
        $this->assertSame(3, $data['groups'][0]['examiners']);
    }

    public function test_the_examiners_of_one_group_are_marked_the_same_way_and_errors_pass_through(): void
    {
        $data = $this->api(['examiners' => [['id' => 1, 'specialty' => 'FCS Urologic Surgery']]])->group(new Request(), 1)->getData(true);
        $this->assertSame('urology', $data['examiners'][0]['exam']);

        $failed = $this->api(['message' => 'Not found'], 404)->group(new Request(), 99);
        $this->assertSame([404, 'Not found'], [$failed->getStatusCode(), $failed->getData(true)['message']]);
    }
}
