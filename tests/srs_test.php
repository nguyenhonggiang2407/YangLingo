<?php
declare(strict_types=1);
require dirname(__DIR__).'/lib/SRS.php';
function ok(bool $v,string $m): void { if(!$v){fwrite(STDERR,"FAIL: $m\n");exit(1);} echo "PASS: $m\n"; }
$now=new DateTimeImmutable('2026-08-22 10:00:00');
$again=SRS::review(null,1,$now);
ok($again['state']==='relearning','Again enters relearning');
ok($again['lapses']===1,'Again increments lapses');
ok($again['due_at']==='2026-08-22 10:10:00','Again schedules a short retry');
$good=SRS::review(null,3,$now);
ok($good['state']==='review','Good enters review');
ok($good['repetitions']===1,'Good increments repetitions');
ok($good['correct_reviews']===1,'Good records a correct review');
$easy=SRS::review($good,4,$now->modify('+1 day'));
ok($easy['stability_days']>$good['stability_days'],'Easy increases stability');
ok(new DateTimeImmutable($easy['due_at'])>$now->modify('+1 day'),'Easy schedules a future review');
$old=['state'=>'mastered','stability_days'=>1e100,'repetitions'=>10,'correct_streak'=>10,'last_reviewed_at'=>'2026-08-01 10:00:00'];
foreach ([2,3,4] as $rating) {
    $result=SRS::review($old,$rating,$now);
    ok($result['interval_days']<=SRS::MAX_INTERVAL_DAYS,'Interval capped for rating '.$rating);
    ok($result['stability_days']<=SRS::MAX_INTERVAL_DAYS,'Stability capped for rating '.$rating);
    ok(new DateTimeImmutable($result['due_at'])<=$now->modify('+365 days'),'Due date capped for rating '.$rating);
}
$retry=SRS::review($old,1,$now);
ok($retry['due_at']==='2026-08-22 10:10:00','Again remains ten minutes for mature cards');
$progress=null;
$day=$now;
for($i=0;$i<80;$i++){
    $progress=SRS::review($progress,4,$day);
    $day=new DateTimeImmutable($progress['due_at']);
    if($progress['interval_days']>365||$progress['stability_days']>365) throw new RuntimeException('Unbounded review');
}
ok($progress['state']==='mastered','Repeated easy reviews preserve mastery');
ok($progress['interval_days']===365.0,'Repeated easy reviews saturate at 365 days');
$invalid=SRS::review(['stability_days'=>NAN,'repetitions'=>1],3,$now);
ok(is_finite($invalid['stability_days']),'Non-finite stability is repaired');
echo "SRS TESTS OK\n";
