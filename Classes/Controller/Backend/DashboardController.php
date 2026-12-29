<?php
declare(strict_types=1);

namespace D3werk\Blackjack\Controller\Backend;

use D3werk\Blackjack\Service\Setup;
use D3werk\Blackjack\Service\Statistics;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Core\Site\SiteFinder;

#[AsController]
final readonly class DashboardController
{
    private const TABS = [
        'overview' => 'Übersicht',
        'users' => 'Spielerkonten',
        'rounds' => 'Spielrunden',
        'rankings' => 'Ranglisten',
        'setup' => 'Einrichtung',
    ];

    public function __construct(
        private ModuleTemplateFactory $templates,
        private UriBuilder $uri,
        private SiteFinder $sites,
        private Setup $setup,
        private Statistics $statistics,
    ) {}

    public function handleRequest(ServerRequestInterface $request): ResponseInterface
    {
        $view = $this->templates->create($request);
        $sites = $this->sites->getAllSites();
        $view->assign('sitesUrl', (string)$this->uri->buildUriFromRoute('site_configuration'));
        if (!$sites) {
            $view->setTitle('Blackjack');
            return $view->renderResponse('Backend/Dashboard');
        }

        // Resolve the folder and group exclusively from a known TYPO3 site.
        $query = array_filter($request->getQueryParams(), 'is_string');
        $post = array_filter((array)$request->getParsedBody(), 'is_string');
        $site = $sites[$post['site'] ?? $query['site'] ?? ''] ?? reset($sites);
        $id = $site->getIdentifier();
        $setup = $this->setup->inspect($site);
        $tab = $query['tab'] ?? 'overview';
        if (!isset(self::TABS[$tab])) {
            $tab = 'overview';
        }
        if (!$setup['ready']) {
            $tab = 'setup';
        }
        $urls = [];
        foreach (self::TABS as $key => $label) {
            $urls[$key] = (string)$this->uri->buildUriFromRoute('site_blackjack', ['site' => $id, 'tab' => $key]);
        }
        $view->setTitle('Blackjack · ' . self::TABS[$tab], $id);
        $view->assignMultiple([
            'sites' => array_keys($sites),
            'siteId' => $id,
            'setup' => $setup,
            'tab' => $tab,
            'tabs' => self::TABS,
            'urls' => $urls,
            'settingsUrl' => (string)$this->uri->buildUriFromRoute('site_configuration.editSettings', [
                'site' => $id, 'returnUrl' => $urls['setup'],
            ]),
        ]);

        $pid = $setup['storagePid'];
        if ($setup['validFolder']) {
            $view->assign('recordsUrl', (string)$this->uri->buildUriFromRoute('records', ['id' => $pid]));
            if ($tab === 'setup') {
                $view->assign('groups', $this->setup->groupsInFolder($pid));
            }
        }
        if ($setup['ready']) {
            $group = $setup['groupUid'];
            // Keep account search terms (often email addresses) out of URLs and access logs.
            $search = mb_substr(trim($post['search'] ?? ''), 0, 100);
            $page = max(1, (int)($post['page'] ?? 1));
            $view->assignMultiple(match ($tab) {
                'overview' => [
                    'overview' => $this->statistics->overview($pid, $group),
                    'recent' => $this->statistics->recent($pid, $group),
                ],
                'users' => [
                    'search' => $search,
                    'list' => $this->statistics->users($pid, $group, $search, $page),
                ],
                'rounds' => ['list' => $this->statistics->rounds($pid, $group, $page)],
                'rankings' => ['rankings' => $this->statistics->rankings($pid, $group)],
                'setup' => [],
            });
        }
        return $view->renderResponse('Backend/Dashboard');
    }
}
