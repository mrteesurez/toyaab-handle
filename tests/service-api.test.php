<?php
/** Disposable test database only. No real service credentials are issued. */
declare(strict_types=1);
require __DIR__ . '/discovery-fixtures.php';
discovery_test_database_guard();
define('TH_ROOT', dirname(__DIR__));
require TH_ROOT . '/includes/helpers.php';
require TH_ROOT . '/includes/errors.php';
$GLOBALS['th_config'] = require TH_ROOT . '/config/config.php';
require TH_ROOT . '/includes/database.php';
require TH_ROOT . '/controllers/ServiceApiController.php';
date_default_timezone_set('UTC');
function api_expect(mixed $actual, mixed $expected): void {
    if ($actual !== $expected) { throw new RuntimeException('API test assertion failed.'); }
}
function api_test(string $name, callable $test): void { $test(); echo 'PASS: ' . $name . PHP_EOL; }
function test_key(string $name, array $scopes = ['handles:read','handles:availability'], int $limit = 60, ?string $rotate = null, int $grace = 0): array {
    $secret = bin2hex(random_bytes(32)); // Ephemeral disposable TEST value only.
    $input = ['service'=>$name,'secret'=>$secret,'scopes'=>$scopes,'requests_per_minute'=>$limit];
    if ($rotate !== null) { $input['rotate_selector']=$rotate; $input['grace_seconds']=$grace; }
    $selector=service_api_import($input, time());
    return ['selector'=>$selector,'secret'=>$secret,'header'=>'Bearer ths_'.$selector.'.'.$secret];
}
function api_call(mixed $header, string $path='/api/v1/handles/toheeb', array $query=[], string $method='GET', ?int $now=null): array {
    return service_api_handle($method,$path,$query,$header,true,$now ?? time());
}

try {
    th_query('DELETE FROM api_request_logs'); th_query('DELETE FROM api_services'); th_query('DELETE FROM users');
    discovery_test_seed();
    $key=test_key('test-search');
    api_test('credentials are stored hashed, never plaintext',function() use($key) {
        $row=service_api_credential($key['selector']);
        api_expect($row['secret_hash'],hash('sha256',$key['secret']));
        api_expect(isset($row['secret']),false);
    });
    api_test('valid trusted service reads requested public response',function() use($key) {
        $r=api_call($key['header']); api_expect($r['status'],200);
        api_expect(array_keys($r['body']['handle']),['username','display_name','avatar','bio','profile_url','verified']);
        api_expect($r['body']['handle']['username'],'toheeb'); api_expect($r['body']['handle']['display_name'],'Toheeb Temitope');
        api_expect($r['body']['handle']['verified'],true);
    });
    api_test('absent and malformed credentials are rejected',function() {
        foreach([null,'','Bearer bad',['token'],'Basic bad'] as $header) { api_expect(api_call($header)['status'],401); }
    });
    api_test('incorrect secret fails constant-time hash verification',function() use($key) {
        api_expect(api_call('Bearer ths_'.$key['selector'].'.'.str_repeat('0',64))['status'],401);
    });
    api_test('query credentials cannot authenticate',function() use($key) {
        api_expect(api_call(null,'/api/v1/handles/toheeb',['api_key'=>$key['header']])['status'],401);
    });
    api_test('handles read scope is enforced',function() {
        $k=test_key('test-availability',['handles:availability']); api_expect(api_call($k['header'])['status'],403);
    });
    api_test('availability scope is enforced',function() {
        $k=test_key('test-readonly',['handles:read']); api_expect(api_call($k['header'],'/api/v1/handles/check',['username'=>'john'])['status'],403);
    });
    api_test('availability returns no private account or profile fields',function() use($key) {
        $r=api_call($key['header'],'/api/v1/handles/check',['username'=>'toheebprivate']);
        api_expect($r['body'],['success'=>true,'availability'=>['username'=>'toheebprivate','available'=>false]]);
    });
    api_test('availability input rejects arrays and malformed names',function() use($key) {
        api_expect(api_call($key['header'],'/api/v1/handles/check',['username'=>['john']])['status'],422);
        api_expect(api_call($key['header'],'/api/v1/handles/check',['username'=>'joh%'])['status'],422);
    });
    foreach(['toheebprivate','toheebunlisted','toheebsuspended','toheebdeactivated','toheebpending','toheebdeleted','toheeblocal','unknownperson','admin'] as $username) {
        api_test('lookup excludes '.$username,function() use($key,$username) {
            $r=api_call($key['header'],'/api/v1/handles/'.$username);
            api_expect($r['status'],404); api_expect($r['body'],['success'=>false,'error'=>'HANDLE_NOT_FOUND']);
        });
    }
    api_test('revoked credential is rejected immediately',function() {
        $k=test_key('test-revoke'); service_api_revoke($k['selector']); api_expect(api_call($k['header'])['status'],401);
    });
    api_test('expired credential is rejected',function() {
        $k=test_key('test-expired'); th_query('UPDATE api_credentials SET expires_at=DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 SECOND) WHERE selector=?',[$k['selector']]);
        api_expect(api_call($k['header'])['status'],401);
    });
    api_test('service revocation blocks every credential',function() {
        $k=test_key('test-disabled'); th_query('UPDATE api_services SET revoked_at=UTC_TIMESTAMP() WHERE name=?',['test-disabled']);
        api_expect(api_call($k['header'])['status'],401);
    });
    api_test('immediate rotation revokes old and enables new credential',function() {
        $old=test_key('test-rotate'); $new=test_key('test-rotate',['handles:read'],60,$old['selector']);
        api_expect(api_call($old['header'])['status'],401); api_expect(api_call($new['header'])['status'],200);
    });
    api_test('rotation grace expires and shares service allowance',function() {
        $old=test_key('test-overlap',['handles:read'],2); $new=test_key('test-overlap',['handles:read'],2,$old['selector'],60);
        $now=time(); api_expect(api_call($old['header'],now:$now)['status'],200);
        api_expect(api_call($new['header'],now:$now)['status'],200);
        api_expect(api_call($new['header'],now:$now)['status'],429);
        api_expect(service_api_authenticate($old['header'],$now+61),null);
    });
    api_test('rate boundary and next minute work with Retry-After',function() {
        $k=test_key('test-quota',['handles:read'],2); $now=intdiv(time(),60)*60+5;
        api_expect(api_call($k['header'],now:$now)['status'],200); api_expect(api_call($k['header'],now:$now)['status'],200);
        $r=api_call($k['header'],now:$now); api_expect($r['status'],429); api_expect($r['headers']['Retry-After'],'55');
        api_expect(api_call($k['header'],now:$now+60)['status'],200);
    });
    api_test('method and unknown route receive JSON errors',function() use($key) {
        api_expect(api_call($key['header'],method:'POST')['status'],405);
        api_expect(api_call($key['header'],'/api/v1/unknown')['status'],404);
    });
    api_test('unencrypted requests are refused',function() use($key) {
        api_expect(service_api_handle('GET','/api/v1/handles/toheeb',[],$key['header'],false,time())['status'],400);
    });
    api_test('audit records exclude tokens, personal queries, contacts and IP',function() use($key) {
        $r=api_call($key['header'],'/api/v1/handles/toheeb',['sensitive'=>'PERSONAL_SENTINEL']);
        $row=th_fetch('SELECT * FROM api_request_logs WHERE request_id=?',[$r['headers']['X-Request-Id']]);
        foreach([$key['secret'],$key['header'],'toheeb','PERSONAL_SENTINEL','PRIVATE_CONTACT'] as $sensitive) {
            api_expect(str_contains(json_encode($row),$sensitive),false);
        }
        api_expect($row['operation'],'handles:read'); api_expect((int)$row['status_code'],200);
    });
    api_test('unsupported scopes cannot be provisioned',function() {
        try { test_key('test-badscope',['admin:*']); } catch(InvalidArgumentException $e) { return; }
        throw new RuntimeException('Invalid scope accepted.');
    });
    api_test('rotation cannot target a different service',function() {
        $old=test_key('test-other-service');
        try { test_key('test-cross-service',['handles:read'],60,$old['selector']); }
        catch(InvalidArgumentException $e) { api_expect(api_call($old['header'])['status'],200); return; }
        throw new RuntimeException('Cross-service rotation accepted.');
    });
    api_test('revoked services cannot silently be re-created',function() {
        try { test_key('test-disabled'); } catch(RuntimeException $e) { return; }
        throw new RuntimeException('Revoked service re-created.');
    });
    api_test('previous secret cannot be reused for a new credential',function() use($key) {
        try { service_api_import(['service'=>'test-search','secret'=>$key['secret'],'scopes'=>['handles:read']],time()); }
        catch(InvalidArgumentException $e) { return; }
        throw new RuntimeException('Secret reused.');
    });
    api_test('expiration and quota provisioning bounds are enforced',function() {
        $input=['service'=>'test-bounds','secret'=>bin2hex(random_bytes(32)),'scopes'=>['handles:read']];
        foreach([['expires_in_days',0],['expires_in_days',366],['requests_per_minute',0],['requests_per_minute',601],['grace_seconds',86401]] as [$field,$value]) {
            try { service_api_import(array_merge($input,[$field=>$value]),time()); }
            catch(InvalidArgumentException $e) { continue; }
            throw new RuntimeException('Invalid bound accepted.');
        }
    });
    api_test('database audit failure fails closed',function() use($key) {
        th_query('RENAME TABLE api_request_logs TO api_request_logs_test_backup');
        try { api_expect(api_call($key['header'])['status'],503); }
        finally { th_query('RENAME TABLE api_request_logs_test_backup TO api_request_logs'); }
    });
    echo "Service API tests passed.\n";
} finally {
    th_query('DELETE FROM api_request_logs'); th_query('DELETE FROM api_services'); th_query('DELETE FROM users');
}
