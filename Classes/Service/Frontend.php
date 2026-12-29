<?php
declare(strict_types=1);

namespace D3werk\Blackjack\Service;

use BK2K\BootstrapPackage\Service\CompileService;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Page\AssetCollector;
use TYPO3\CMS\Core\Site\Entity\Site;

final readonly class Frontend
{
    public function __construct(
        private Setup $setup,
        private AssetCollector $assets,
        private CompileService $compiler,
    ) {}

    public function prepare(ServerRequestInterface $request): array
    {
        // Use the site's Bootstrap SCSS compiler only on pages containing a Blackjack plugin.
        if (!$this->assets->hasStyleSheet('blackjack')) {
            $css = $this->compiler->getCompiledFile($request, 'EXT:blackjack/Resources/Public/Scss/table.scss');
            if ($css !== null) {
                $this->assets->addStyleSheet('blackjack', $css);
            }
        }
        $site = $request->getAttribute('site');
        return $site instanceof Site ? $this->setup->inspect($site) : ['ready' => false];
    }
}
