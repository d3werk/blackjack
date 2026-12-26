<?php
declare(strict_types=1);

namespace D3werk\Blackjack\Controller;

use D3werk\Blackjack\Domain\Game;
use D3werk\Blackjack\Service\Players;
use D3werk\Blackjack\Service\Registration;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\SecurityAspect;
use TYPO3\CMS\Core\Security\RequestToken;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

final class TableController extends ActionController
{
    public function __construct(
        private readonly Context $context,
        private readonly Players $players,
        private readonly Registration $registration,
    ) {}

    public function indexAction(): ResponseInterface
    {
        $pid = (int)($this->settings['storagePid'] ?? 0);
        $group = (int)($this->settings['groupUid'] ?? 0);
        $sender = trim((string)($this->settings['sender'] ?? ''));
        if (!$this->registration->configured($pid,$group,$sender)) {
            $this->view->assign('setupError', true);
            return $this->htmlResponse();
        }
        $uid = (int)$this->context->getPropertyFromAspect('frontend.user','id',0);
        $groups = $this->context->getPropertyFromAspect('frontend.user','groupIds',[]);
        $allowed = $uid > 0 && in_array($group,array_map('intval',$groups),true)
            && $this->players->isMember($uid,$pid,$group);
        $scope = "blackjack/$pid/$group/$uid";
        $security = SecurityAspect::provideIn($this->context);
        $body = $this->request->getParsedBody();
        $notice = $error = $email = '';
        if ($this->request->getMethod() === 'POST' && is_array($body) && isset($body['bjAction'])) {
            try {
                $token = $security->getReceivedRequestToken();
                if (!$token instanceof RequestToken || $token->scope !== $scope) {
                    throw new \DomainException('Formular abgelaufen. Bitte wiederhole den Vorgang.');
                }
                $data = array_filter($body,'is_string');
                $action = $data['bjAction'] ?? '';
                if (!$uid && in_array($action,['send','register'],true)) {
                    $email = trim($data['email'] ?? '');
                    $notice = $this->registration->process($action,$data,$pid,$group,$sender,
                        (string)($this->request->getServerParams()['REMOTE_ADDR'] ?? 'unknown'));
                } elseif ($allowed && $action === 'profile') {
                    $this->players->create($uid,trim($data['alias'] ?? ''));
                } elseif ($allowed) {
                    $this->players->move($uid,$data['revision'] ?? '',$action,$data['bet'] ?? '');
                } else {
                    throw new \DomainException('Bitte melde dich mit einem Spielerkonto an.');
                }
            } catch (\DomainException $e) {
                $error = $e->getMessage();
            } catch (\Throwable $e) {
                \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(\TYPO3\CMS\Core\Log\LogManager::class)->getLogger(self::class)->error('Blackjack: Aktion fehlgeschlagen', ['type'=>$e::class,'code'=>$e->getCode()]);
                $error = 'Vorgang fehlgeschlagen. Bitte versuche es später erneut.';
            }
        }
        $player = $allowed ? $this->players->find($uid) : false;
        $this->view->assignMultiple([
            'token'=>RequestToken::create($scope),
            'loggedIn'=>$uid>0,'allowed'=>$allowed,'email'=>$email,'notice'=>$notice,'error'=>$error,
            'name'=>$player['nickname'] ?? '', 'revision'=>$player['revision'] ?? 0,
            'game'=>$player ? (new Game($player['game_state']))->view() : null,
            'chips'=>Game::CHIPS, 'leaders'=>$this->players->leaders($pid,$group),
        ]);
        return $this->htmlResponse();
    }
}
