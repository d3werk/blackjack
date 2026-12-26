<?php
declare(strict_types=1);

use D3werk\Blackjack\Domain\Game;

require_once __DIR__.'/../Classes/Domain/Game.php';

function check(bool $ok, string $test): void
{
    if (!$ok) {
        throw new RuntimeException($test);
    }
}

function rig(array $cards, int $bet = 10): Game
{
    $state = json_decode((new Game())->save(), true);
    $state['shoe'] = array_merge(array_fill(0,100,2),array_reverse($cards));
    $game = new Game(json_encode($state));
    $game->play('deal',$bet);
    return $game;
}

function rejected(callable $fn): void
{
    try {
        $fn();
    } catch (DomainException) {
        return;
    }
    throw new RuntimeException('Illegal move accepted');
}

check(Game::points([0,13,8]) === [21,true],'soft 21');
check(Game::points([0,13,8,12]) === [21,false],'hard 21');
foreach ([-1,0,1,7,1005] as $n) {
    rejected(fn()=>(new Game())->play('deal',$n));
}
check(rig([0,8,12,7],5)->view()['bank']===1007,'natural floor');
$g = rig([0,0,12,12]);
$g->play('decline');
check($g->view()['bank']===1000 && $g->view()['push']===1,'double blackjack');
$g = rig([9,0,7,10]);
check($g->view()['hidden'] && count($g->view()['dealer']['cards'])===1 && !isset($g->view()['shoe']),'secret');
$g->play('insure');
check($g->view()['bank']===1000,'insured');
$g = rig([8,0,8,5]);
$g->play('insure');
$g->play('stand');
check($g->view()['bank']===1005 && count($g->view()['dealer']['cards'])===2,'stand soft 17');
$g = rig([5,9,4,7,12]);
$g->play('double');
check($g->view()['bank']===1020,'double');
$g = rig([9,8,6,9],5);
$g->play('surrender');
check($g->view()['bank']===997,'surrender floor');
$g = rig([0,9,0,8,9,9]);
$g->play('split');
check($g->view()['bank']===1020 && $g->view()['blackjacks']===0,'aces split');
$g = rig([7,9,7,8,7,7,7,7,7,7]);
for ($i=0;$i<3;$i++) {
    $g->play('split');
}
rejected(fn()=>$g->play('split'));
rejected(fn()=>$g->play('surrender'));
rejected(fn()=>$g->play('reset'));
for ($i=0;$i<4;$i++) {
    $g->play('stand');
}
check($g->view()['loss']===4 && $g->view()['bank']===960,'four hands');
$g = rig([9,8,6,9,8]);
$g->play('hit');
check($g->view()['loss']===1,'bust');
$g = rig([10,8,11,9],1000);
rejected(fn()=>$g->play('split'));
rejected(fn()=>$g->play('double'));
$g = new Game();
for ($i=0;$i<5000;$i++) {
    if ($g->view()['bank'] < 50) {
        $g->play('reset');
    }
    $start = $g->view()['bank'];
    $g->play('deal',10);
    for ($step=0;$g->view()['phase'] !== 'done';$step++) {
        check($step<50,'termination');
        $g = new Game($g->save());
        $v = $g->view();
        check($v['bank']>=0 && $v['bank']+$v['stake']===$start,'funds');
        $g->play(array_rand($v['moves']));
    }
    $v = $g->view();
    check($v['bank']===$start+$v['net'] && $v['bank']>=0,'balance');
    $g->play('next');
}
echo "OK: rules and 5000 randomized rounds\n";
