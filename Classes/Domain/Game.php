<?php
declare(strict_types=1);

namespace D3werk\Blackjack\Domain;

use DomainException;
use Random\Randomizer;

/** Card IDs 0..51. Only the server sees the shoe and hole card. */
final class Game
{
    public const CHIPS = [5, 25, 100, 500];
    private array $s;

    public function __construct(?string $json = null)
    {
        $this->s = $json === null ? [
            'bank'=>1000, 'shoe'=>[], 'phase'=>'bet', 'dealer'=>[], 'hands'=>[],
            'active'=>0, 'insurance'=>0, 'stake'=>0, 'net'=>0,
            'win'=>0, 'loss'=>0, 'push'=>0, 'blackjacks'=>0,
        ] : json_decode($json, true, 32, JSON_THROW_ON_ERROR);
    }

    public function save(): string
    {
        return json_encode($this->s, JSON_THROW_ON_ERROR);
    }

    public static function points(array $cards): array
    {
        $total = 0;
        $ace = false;
        foreach ($cards as $card) {
            $value = min(10, $card % 13 + 1);
            $total += $value;
            $ace = $ace || $value === 1;
        }
        $soft = $ace && $total <= 11;
        return [$total + ($soft ? 10 : 0), $soft];
    }

    private function actions(): array
    {
        $s = $this->s;
        if ($s['phase'] === 'bet') {
            return $s['bank'] >= 5 ? ['deal', 'reset'] : ['reset'];
        }
        if ($s['phase'] === 'done') {
            return ['next', 'reset'];
        }
        if ($s['phase'] === 'insurance') {
            return ['insure','decline'];
        }
        $h = $s['hands'][$s['active']];
        $a = ['hit','stand'];
        if (count($h['cards']) === 2) {
            if (!$h['split']) {
                $a[] = 'surrender';
            }
            if ($s['bank'] >= $h['bet']) {
                $a[] = 'double';
                [$x,$y] = $h['cards'];
                if (count($s['hands']) < 4 && min(9,$x%13) === min(9,$y%13)) {
                    $a[] = 'split';
                }
            }
        }
        return $a;
    }

    public function play(string $move, int $bet = 0): void
    {
        if (!in_array($move, $this->actions(), true)) {
            throw new DomainException('Dieser Zug ist jetzt nicht möglich.');
        }
        $s = &$this->s;
        switch ($move) {
            case 'reset':
                $this->s = (new self())->s;
                return;
            case 'next':
                $s['phase'] = 'bet';
                $s['hands'] = $s['dealer'] = [];
                $s['net'] = $s['insurance'] = $s['stake'] = $s['active'] = 0;
                return;
            case 'deal':
                if ($bet < 5 || $bet % 5 !== 0 || $bet > min(1000000,$s['bank'])) {
                    throw new DomainException('Bitte wähle einen gültigen Einsatz.');
                }
                if (count($s['shoe']) < 80) {
                    $s['shoe'] = (new Randomizer(new \Random\Engine\Secure()))->shuffleArray(
                        array_merge(...array_fill(0, 6, range(0,51)))
                    );
                }
                $this->stake($bet);
                $first = $this->draw();
                $up = $this->draw();
                $s['hands'][] = ['cards'=>[$first,$this->draw()], 'bet'=>$bet, 'split'=>false,
                    'done'=>false, 'fold'=>false, 'result'=>''];
                $s['dealer'] = [$up,$this->draw()];
                if ($up%13 === 0 && $s['bank'] >= intdiv($bet,2)) {
                    $s['phase'] = 'insurance';
                    return;
                }
                $this->peek();
                return;
            case 'insure':
                $s['insurance'] = intdiv($s['stake'],2);
                $this->stake($s['insurance']);
                $this->peek();
                return;
            case 'decline':
                $this->peek();
                return;
        }
        $i = $s['active'];
        $h = &$s['hands'][$i];
        switch ($move) {
            case 'split':
                $this->stake($h['bet']);
                $h['split'] = true;
                $aces = $h['cards'][0]%13 === 0;
                $other = $h;
                $other['cards'] = [array_pop($h['cards']), $this->draw()];
                $h['cards'][] = $this->draw();
                $h['done'] = $other['done'] = $aces;
                array_splice($s['hands'], $i+1, 0, [$other]);
                break;
            case 'double':
                $this->stake($h['bet']);
                $h['bet'] *= 2;
                $h['cards'][] = $this->draw();
                $h['done'] = true;
                break;
            case 'hit':
                $h['cards'][] = $this->draw();
                break;
            case 'surrender':
                $h['fold'] = true;
                $h['done'] = true;
                break;
            case 'stand':
                $h['done'] = true;
        }
        unset($h);
        $this->advance();
    }

    private function stake(int $amount): void
    {
        $this->s['bank'] -= $amount;
        $this->s['stake'] += $amount;
    }

    private function draw(): int
    {
        return array_pop($this->s['shoe']);
    }

    private function peek(): void
    {
        if (self::points($this->s['dealer'])[0] === 21 || self::points($this->s['hands'][0]['cards'])[0] === 21) {
            $this->settle();
        } else {
            $this->s['phase'] = 'play';
        }
    }

    private function advance(): void
    {
        $live = false;
        foreach ($this->s['hands'] as $i=>$h) {
            $total = self::points($h['cards'])[0];
            if (!$h['done'] && $total < 21) {
                $this->s['active'] = $i;
                return;
            }
            $live = $live || (!$h['fold'] && $total <= 21);
        }
        while ($live && self::points($this->s['dealer'])[0] < 17) {
            $this->s['dealer'][] = $this->draw();
        }
        $this->settle();
    }

    private function settle(): void
    {
        $s = &$this->s;
        $dealer = self::points($s['dealer'])[0];
        $dealerBj = $dealer === 21 && count($s['dealer']) === 2;
        $paid = $dealerBj ? 3*$s['insurance'] : 0;
        foreach ($s['hands'] as &$h) {
            $v = self::points($h['cards'])[0];
            $bj = !$h['split'] && $v === 21 && count($h['cards']) === 2;
            $b = $h['bet'];
            [$result,$pay,$label] = match (true) {
                $h['fold'] => ['loss',intdiv($b,2),'Aufgegeben'],
                $v > 21 => ['loss',0,'Überkauft'],
                $bj && $dealerBj => ['push',$b,'Beide Blackjack'],
                $bj => ['win',intdiv(5*$b,2),'Blackjack'],
                $dealerBj => ['loss',0,'Bank hat Blackjack'],
                $dealer > 21 || $v > $dealer => ['win',2*$b,'Gewonnen'],
                $v === $dealer => ['push',$b,'Unentschieden'],
                default => ['loss',0,'Verloren'],
            };
            $h['result'] = $label.' · '.sprintf('%+d',$pay-$b);
            ++$s[$result];
            if ($bj && !$dealerBj) {
                ++$s['blackjacks'];
            }
            $paid += $pay;
        }
        $s['net'] = $paid - $s['stake'];
        $s['bank'] = min(1000000000, $s['bank'] + $paid);
        $s['phase'] = 'done';
    }

    private static function display(array $ids): array
    {
        [$value,$soft] = self::points($ids);
        $cards = [];
        foreach ($ids as $id) {
            $suit = intdiv($id,13);
            $cards[] = ['rank'=>explode(' ','A 2 3 4 5 6 7 8 9 10 J Q K')[$id%13],
                'suit'=>['♠','♥','♦','♣'][$suit], 'red'=>in_array($suit,[1,2],true)];
        }
        return ['cards'=>$cards,'value'=>$ids ? $value.($soft ? ' soft' : '') : '–'];
    }

    public function view(): array
    {
        $v = $this->s;
        unset($v['shoe']);
        $v['hidden'] = in_array($v['phase'],['insurance','play'],true);
        $v['dealer'] = self::display($v['hidden'] ? [$v['dealer'][0]] : $v['dealer']);
        foreach ($v['hands'] as $i=>$h) {
            $v['hands'][$i] = self::display($h['cards']) + ['bet'=>$h['bet'],'result'=>$h['result'],
                'current'=>$v['phase']==='play' && $v['active']===$i];
        }
        $v['count'] = $v['win']+$v['loss']+$v['push'];
        $v['moves'] = array_fill_keys($this->actions(),true);
        $v['limit'] = min(1000000, $v['bank']);
        $v['message'] = match ($v['phase']) {
            'bet' => $v['bank'] < 5 ? 'Zu wenig Chips. Starte eine neue Serie.' : 'Wähle deinen Einsatz',
            'insurance' => 'Versicherung für '.intdiv($v['stake'],2).' Chips?',
            'play' => 'Du bist dran · Hand '.($v['active']+1),
            'done' => 'Rundenbilanz '.sprintf('%+d',$v['net']).' Chips',
        };
        return $v;
    }
}
