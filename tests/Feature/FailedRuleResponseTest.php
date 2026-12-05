<?php

namespace Tests\Feature;

use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Request;
use Tests\TestCase;

class FailedRuleResponseTest extends TestCase
{
    private function probe(ValidationRule $rule, $id = 1)
    {
        $controller = new class extends Controller
        {
            public function run($id, $rule)
            {
                return $this->failedRuleResponse($id, $rule);
            }
        };

        return $controller->run($id, $rule);
    }

    private function rule(bool $passes): ValidationRule
    {
        return new class($passes) implements ValidationRule
        {
            public function __construct(private bool $passes) {}

            public function validate(string $attribute, mixed $value, Closure $fail): void
            {
                if (! $this->passes) {
                    $fail('Not allowed.');
                }
            }
        };
    }

    public function test_passing_rule_returns_null(): void
    {
        $this->assertNull($this->probe($this->rule(true)));
    }

    public function test_failing_rule_returns_json_422_for_ajax(): void
    {
        $this->app->instance('request', Request::create('/x', 'POST', [], [], [], ['HTTP_ACCEPT' => 'application/json']));

        $response = $this->probe($this->rule(false));

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('Not allowed.', $response->getData(true)['message']);
    }
}
