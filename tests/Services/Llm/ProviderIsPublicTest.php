<?php

namespace NextDeveloper\AI\Tests\Services\Llm;

use NextDeveloper\AI\Database\Models\LlmProviders;
use NextDeveloper\AI\Services\PlatformAccount;
use PHPUnit\Framework\TestCase;

class ProviderIsPublicTest extends TestCase
{
    protected function tearDown(): void
    {
        PlatformAccount::fake(null, false);
    }

    /**
     * @param array<string, mixed> $attributes
     */
    private function provider(array $attributes): LlmProviders
    {
        $model = (new \ReflectionClass(LlmProviders::class))->newInstanceWithoutConstructor();
        $model->setRawAttributes($attributes);

        return $model;
    }

    public function test_a_provider_without_an_owner_is_a_platform_provider(): void
    {
        PlatformAccount::fake(5);

        $this->assertTrue($this->provider(['iam_account_id' => null])->isPlatformProvider());
    }

    public function test_a_provider_of_the_platform_account_is_a_platform_provider(): void
    {
        PlatformAccount::fake(5);

        $this->assertTrue($this->provider(['iam_account_id' => 5])->isPlatformProvider());
    }

    public function test_a_provider_of_another_account_is_not_one_until_an_admin_flags_it_public(): void
    {
        PlatformAccount::fake(5);

        $this->assertFalse($this->provider(['iam_account_id' => 9, 'is_public' => false])->isPlatformProvider());
        $this->assertTrue($this->provider(['iam_account_id' => 9, 'is_public' => true])->isPlatformProvider());
    }

    public function test_the_flag_is_fillable_and_cast_to_a_boolean(): void
    {
        $model = (new \ReflectionClass(LlmProviders::class))->newInstanceWithoutConstructor();

        $this->assertContains('is_public', $model->getFillable());
        $this->assertSame('boolean', $model->getCasts()['is_public']);
    }
}
