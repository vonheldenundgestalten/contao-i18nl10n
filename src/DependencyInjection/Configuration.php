<?php

declare(strict_types=1);

namespace Verstaerker\I18nl10nBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('verstaerker_i18nl10n');

        $treeBuilder
            ->getRootNode()
            ->children()
                ->booleanNode('browser_language_redirect')
                    ->info('Redirect requests to "/" to the best matching localization if the browser does not accept the default language of the root page.')
                    ->defaultTrue()
                ->end()
            ->end()
        ;

        return $treeBuilder;
    }
}
