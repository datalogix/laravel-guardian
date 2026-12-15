<?php

namespace Datalogix\Guardian\Testing\Concerns;

use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

trait MakesInertiaRequests
{
    /**
     * @return TestResponse<Response>
     */
    protected function inertiaGet(string $uri): TestResponse
    {
        return $this->get($uri, ['X-Inertia' => 'true']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return TestResponse<Response>
     */
    protected function inertiaPost(string $uri, array $data = []): TestResponse
    {
        return $this->post($uri, $data, ['X-Inertia' => 'true']);
    }

    /**
     * @return TestResponse<Response>
     */
    protected function inertiaDelete(string $uri): TestResponse
    {
        return $this->delete($uri, [], ['X-Inertia' => 'true']);
    }

    /**
     * @param  TestResponse<Response>  $response
     * @param  array<string, mixed>  $props  Prop path, in dot notation => expected value.
     */
    protected function assertInertiaPage(TestResponse $response, string $component, array $props = []): void
    {
        $response->assertOk()
            ->assertHeader('X-Inertia', 'true')
            ->assertJsonPath('component', $component);

        foreach ($props as $path => $expected) {
            $response->assertJsonPath("props.{$path}", $expected);
        }
    }
}
