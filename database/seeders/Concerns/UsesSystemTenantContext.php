<?php
namespace Database\Seeders\Concerns;
use App\Models\Tenant;
trait UsesSystemTenantContext {
protected function withSystemTenant(callable $callback): mixed {
$c=app(); $had=$c->bound('tenant'); $old=$had?$c->make('tenant'):null;
$t=Tenant::query()->where('code','SYSTEM')->firstOrFail(); $c->instance('tenant',$t);
try { return $callback($t); } finally { if($had){$c->instance('tenant',$old);}else{$c->forgetInstance('tenant');} }
}
}
