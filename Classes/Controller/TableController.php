<?php
declare(strict_types=1);

namespace D3werk\Blackjack\Controller;

use D3werk\Blackjack\Domain\Game;
use D3werk\Blackjack\Service\Frontend;
use D3werk\Blackjack\Service\Players;
use D3werk\Blackjack\Service\Registration;
use D3werk\Blackjack\Service\Statistics;
use DomainException;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\SecurityAspect;
use TYPO3\CMS\Core\Security\RequestToken;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

final class TableController extends ActionController
{
    public function __construct(
        private readonly Context $context,
        private readonly Frontend $frontend,
        private readonly Players $players,
        private readonly Registration $registration,
        private readonly Statistics $statistics,
        private readonly LoggerInterface $logger,
    ) {}

    public function indexAction(): ResponseInterface
    {
        $setup = $this->frontend->prepare($this->request);
        $uid = (int)$this->context->getPropertyFromAspect('frontend.user', 'id', 0);
        $site = $this->request->getAttribute('site')->getIdentifier();
        $demo = !$setup['ready'] || !empty($this->settings['demoOnly']);
        $scope = $demo ? "blackjack/demo/$site/$uid" : "blackjack/$site/{$setup['storagePid']}/{$setup['groupUid']}/$uid";
        $this->view->assignMultiple([
            'token' => RequestToken::create($scope),
            'chips' => Game::CHIPS,
            'demo' => $demo,
            'showRankings' => !$demo && empty($this->settings['hideRankings']),
            'loggedIn' => $uid > 0,
        ]);

        $data = [];
        $body = $this->request->getParsedBody();
        if ($this->request->getMethod() === 'POST' && is_array($body) && isset($body['bjAction'])) {
            $token = SecurityAspect::provideIn($this->context)->getReceivedRequestToken();
            if ($token instanceof RequestToken && $token->scope === $scope) {
                $data = array_filter($body, 'is_string');
            } else {
                $this->view->assign('error', 'Formular abgelaufen. Bitte wiederhole den Vorgang.');
            }
        }

        if ($demo) {
            $this->guestTable("blackjack.demo.$site", $data);
        } else {
            $this->memberTable($uid, $setup, $data);
        }
        return $this->htmlResponse();
    }

    /** Guest chips and cards stay in the TYPO3 session and cannot enter any leaderboard. */
    private function guestTable(string $key, array $data): void
    {
        $session = $this->request->getAttribute('frontend.user');
        $state = $session->getKey('ses', $key);
        $revision = $state['revision'] ?? 0;
        $game = new Game($state['game'] ?? null);
        if (isset($data['bjAction'])) {
            try {
                if (($data['revision'] ?? '') !== (string)$revision) {
                    throw new DomainException('Bitte prüfe den aktuellen Spielstand und wiederhole deinen Zug.');
                }
                $bet = $data['bet'] ?? '';
                $game->play($data['bjAction'], preg_match('/^[0-9]{1,7}$/D', $bet) ? (int)$bet : 0);
                $session->setKey('ses', $key, ['revision' => ++$revision, 'game' => $game->save()]);
            } catch (DomainException $e) {
                $this->view->assign('error', $e->getMessage());
            }
        }
        $this->view->assignMultiple([
            'allowed' => true,
            'name' => 'Gast',
            'revision' => $revision,
            'game' => $game->view(),
        ]);
    }

    private function memberTable(int $uid, array $setup, array $data): void
    {
        $pid = $setup['storagePid'];
        $group = $setup['groupUid'];
        $groups = $this->context->getPropertyFromAspect('frontend.user', 'groupIds', []);
        $allowed = $uid > 0 && in_array($group, array_map('intval', $groups), true)
            && $this->players->isMember($uid, $pid, $group);
        $action = $data['bjAction'] ?? '';
        if ($action !== '') {
            try {
                if (!$uid && $setup['registration'] && in_array($action, ['send', 'register'], true)) {
                    $this->view->assign('email', trim($data['email'] ?? ''));
                    $this->view->assign('notice', $this->registration->process(
                        $action, $data, $pid, $group, $setup['sender'],
                        (string)($this->request->getServerParams()['REMOTE_ADDR'] ?? 'unknown')
                    ));
                } elseif ($allowed && $action === 'profile') {
                    $this->players->create($uid, trim($data['alias'] ?? ''));
                } elseif ($allowed) {
                    $this->players->move($uid, $data['revision'] ?? '', $action, $data['bet'] ?? '');
                } else {
                    throw new DomainException('Bitte melde dich mit einem Spielerkonto an.');
                }
            } catch (DomainException $e) {
                $this->view->assign('error', $e->getMessage());
            } catch (\Throwable $e) {
                $this->logger->error('Blackjack: Aktion fehlgeschlagen', ['type' => $e::class, 'code' => $e->getCode()]);
                $this->view->assign('error', 'Vorgang fehlgeschlagen. Bitte versuche es später erneut.');
            }
        }
        $player = $allowed ? $this->players->find($uid) : false;
        $this->view->assignMultiple([
            'allowed' => $allowed,
            'loginPid' => $setup['loginPid'],
            'registrationEnabled' => $setup['registration'],
            'name' => $player['nickname'] ?? '',
            'revision' => $player['revision'] ?? 0,
            'game' => $player ? (new Game($player['game_state']))->view() : null,
            'rankings' => empty($this->settings['hideRankings']) ? $this->statistics->rankings($pid, $group) : [],
        ]);
    }
}
