<?php
namespace Tests\Unit;

use App\Models\User;
use App\Policies\TenantPolicy;
use Illuminate\Database\Eloquent\Model;
use Tests\TestCase;

class TenantPolicyTest extends TestCase
{
    public function test_tenant_access_rules(): void
    {
        $policy = new TenantPolicy();
        $user = new User();
        $model = new class extends Model {};

        $user->tenant_id = 10;
        $model->tenant_id = 10;
        $this->assertTrue($policy->access($user, $model));

        $model->tenant_id = 20;
        $this->assertFalse($policy->access($user, $model));

        $user->tenant_id = null;
        $this->assertFalse($policy->access($user, $model));

        $user->tenant_id = 10;
        $model->tenant_id = null;
        $this->assertFalse($policy->access($user, $model));
    }
}
