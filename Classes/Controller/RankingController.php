<?php
declare(strict_types=1);

namespace D3werk\Blackjack\Controller;

use D3werk\Blackjack\Service\Frontend;
use D3werk\Blackjack\Service\Statistics;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

final class RankingController extends ActionController
{
    public function __construct(private readonly Frontend $frontend, private readonly Statistics $statistics) {}

    public function indexAction(): ResponseInterface
    {
        $setup = $this->frontend->prepare($this->request);
        $metric = $this->settings['metric'] ?? 'all';
        $this->view->assignMultiple([
            'metric' => in_array($metric, ['best', 'wins', 'blackjacks'], true) ? $metric : 'all',
            'setupError' => !$setup['ready'],
            'rankings' => $setup['ready'] ? $this->statistics->rankings($setup['storagePid'], $setup['groupUid']) : [],
        ]);
        return $this->htmlResponse();
    }
}
