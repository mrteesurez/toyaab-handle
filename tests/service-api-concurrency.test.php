<?php
/** Independent PDO connections exercise concurrent quota enforcement. */
declare(strict_types=1);
require __DIR__ . '/discovery-fixtures.php';
discovery_test_database_guard();
define('TH_ROOT', dirname(__DIR__));
require TH_ROOT . '/includes/helpers.php';
require TH_ROOT . '/includes/errors.php';
$GLOBALS['th_config'] = require TH_ROOT . '/config/config.php';
require TH_ROOT . '/includes/database.php';
require TH_ROOT . '/controllers/ServiceApiController.php';
if (($argv[1] ?? '') === 'worker') {
    $input=json_decode(stream_get_contents(STDIN),true,8,JSON_THROW_ON_ERROR);
    while(microtime(true)<$input['start']) { usleep(1000); }
    $response=service_api_handle('GET','/api/v1/handles/toheeb',[],$input['header'],true,$input['now']);
    echo $response['status']; exit;
}
$secret=bin2hex(random_bytes(32)); // Ephemeral test secret; stdin only.
$selector=service_api_import(['service'=>'test-concurrent','secret'=>$secret,'scopes'=>['handles:read'],'requests_per_minute'=>3],time());
$header='Bearer ths_'.$selector.'.'.$secret;
$processes=[];
try {
    $start=microtime(true)+.5;
    for($i=0;$i<8;$i++) {
        $process=proc_open([PHP_BINARY,__FILE__,'worker'],[['pipe','r'],['pipe','w'],['pipe','w']],$pipes);
        if(!is_resource($process)) { throw new RuntimeException('Worker could not start.'); }
        fwrite($pipes[0],json_encode(['header'=>$header,'start'=>$start,'now'=>time()])); fclose($pipes[0]);
        $processes[]=[$process,$pipes];
    }
    $statuses=[];
    foreach($processes as [$process,$pipes]) {
        $statuses[]=(int)stream_get_contents($pipes[1]);fclose($pipes[1]);
        $error=stream_get_contents($pipes[2]);fclose($pipes[2]);
        if(proc_close($process)!==0 || $error!=='') { throw new RuntimeException('Quota worker failed.'); }
    }
    // Public handle may be absent in an empty test DB: quota still counts 404 reads.
    $allowed=count(array_filter($statuses,static fn($status)=>in_array($status,[200,404],true)));
    $denied=count(array_filter($statuses,static fn($status)=>$status===429));
    if($allowed!==3 || $denied!==5) { throw new RuntimeException('Concurrent quota exceeded.'); }
    echo "PASS: eight independent concurrent PHP requests allow exactly three and rate-limit five.\n";
} finally {
    $row=service_api_credential($selector);
    if($row!==null) {
        th_query('DELETE FROM api_request_logs WHERE service_id=?',[(int)$row['service_id']]);
        th_query('DELETE FROM api_services WHERE id=?',[(int)$row['service_id']]);
    }
}
