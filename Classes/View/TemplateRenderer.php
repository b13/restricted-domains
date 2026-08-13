<?php

declare(strict_types=1);

namespace B13\RestrictedDomains\View;

/*
 * This file is part of TYPO3 CMS-based extension "restricted_domains" by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use TYPO3\CMS\Fluid\View\StandaloneView;

/**
 * Renders a Fluid template with whichever view API the TYPO3 version at hand offers.
 *
 * TYPO3 v13.3 introduced the ViewFactory and v14 dropped StandaloneView, so no single API covers
 * all supported versions. The factory is fetched from the container instead of being injected into
 * the constructor on purpose: on v12 the interface does not exist, and a constructor argument
 * typed against it would already fail while the container is built.
 */
class TemplateRenderer
{
    /**
     * @param array<string, mixed> $variables
     */
    public function render(string $templateName, string $templateRootPath, array $variables, ServerRequestInterface $request): string
    {
        // TYPO3 v13.3+
        if (interface_exists(ViewFactoryInterface::class)) {
            $view = GeneralUtility::makeInstance(ViewFactoryInterface::class)->create(new ViewFactoryData(
                templateRootPaths: [$templateRootPath],
                request: $request,
            ));
            $view->assignMultiple($variables);
            return $view->render($templateName);
        }

        // TYPO3 v12
        $view = GeneralUtility::makeInstance(StandaloneView::class);
        $view->setRequest($request);
        $view->setTemplateRootPaths([$templateRootPath]);
        $view->setTemplate($templateName);
        $view->assignMultiple($variables);
        return $view->render();
    }
}
