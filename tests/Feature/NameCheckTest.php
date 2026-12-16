<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NameCheckTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.ninerouter.api_key' => 'test-key', 'services.ninerouter.api_base' => 'https://ai.test/v1']);
    }

    private function fakeContent(string $content): void
    {
        Http::fake(['ai.test/*' => Http::response(['choices' => [['message' => ['content' => $content]]]])]);
    }

    public function test_alias_verdict_is_flagged_as_not_plausible(): void
    {
        $this->fakeContent('{"words":[{"w":"Dadang","type":"name","cat":"none"},{"w":"Knalpot","type":"non-name","cat":"B"}],"rule":"R4","verdict":"alias","confidence":0.97}');

        $this->postJson('/name-check', ['name' => 'dadang knalpot'])->assertOk()->assertJson(['plausible' => false]);
    }

    public function test_real_verdict_is_plausible(): void
    {
        $this->fakeContent('{"words":[],"rule":"R2","verdict":"real","confidence":0.98}');

        $this->postJson('/name-check', ['name' => 'Budi Santoso'])->assertOk()->assertJson(['plausible' => true]);
    }

    public function test_verdict_is_parsed_from_markdown_fenced_output(): void
    {
        $this->fakeContent("```json\n{\"words\":[],\"rule\":\"R3\",\"verdict\":\"alias\",\"confidence\":0.9}\n```");

        $this->postJson('/name-check', ['name' => 'Ketek Bau'])->assertJson(['plausible' => false]);
    }

    public function test_prompt_and_name_are_sent_to_the_model(): void
    {
        $this->fakeContent('{"verdict":"real"}');

        $this->postJson('/name-check', ['name' => '  Budi   Santoso '])->assertOk();

        Http::assertSent(function ($request) {
            $messages = $request['messages'];

            return $request['temperature'] === 0
                && str_contains($messages[0]['content'], 'R4.')
                && $messages[1]['content'] === 'Input: Budi Santoso';
        });
    }

    public function test_ai_failure_fails_open_and_is_not_cached(): void
    {
        Http::fake(['ai.test/*' => Http::sequence()->push('boom', 500)->push(['choices' => [['message' => ['content' => '{"verdict":"alias"}']]]])]);

        $this->postJson('/name-check', ['name' => 'Ketek Bau'])->assertJson(['plausible' => true]);
        $this->postJson('/name-check', ['name' => 'Ketek Bau'])->assertJson(['plausible' => false]);
    }

    public function test_unparseable_output_fails_open(): void
    {
        $this->fakeContent('I think this is a nickname');

        $this->postJson('/name-check', ['name' => 'Ketek Bau'])->assertJson(['plausible' => true]);
    }

    public function test_result_is_cached_per_name(): void
    {
        $this->fakeContent('{"verdict":"alias"}');

        $this->postJson('/name-check', ['name' => 'Ketek Bau'])->assertJson(['plausible' => false]);
        $this->postJson('/name-check', ['name' => 'ketek  bau'])->assertJson(['plausible' => false]);

        Http::assertSentCount(1);
    }

    public function test_missing_api_key_fails_open_without_http_call(): void
    {
        config(['services.ninerouter.api_key' => '']);
        Http::fake();

        $this->postJson('/name-check', ['name' => 'dadang knalpot'])->assertJson(['plausible' => true]);
        Http::assertNothingSent();
    }

    public function test_name_is_required(): void
    {
        $this->postJson('/name-check', [])->assertStatus(422)->assertJsonValidationErrors('name');
    }

    public function test_streamed_sse_response_is_supported(): void
    {
        $sse = 'data: {"choices":[{"delta":{"role":"assistant"}}]}'."\n"
            .'data: {"choices":[{"delta":{"content":"{\"ver"}}]}'."\n"
            .'data: {"choices":[{"delta":{"content":"dict\":\"alias\"}"}}]}'."\n"
            .'data: [DONE]'."\n";
        Http::fake(['ai.test/*' => Http::response($sse)]);

        $this->postJson('/name-check', ['name' => 'Ketek Bau'])->assertJson(['plausible' => false]);
    }
}
