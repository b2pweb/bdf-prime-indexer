<?php

namespace Bdf\Prime\Indexer\Bundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\NodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

use function array_filter;
use function constant;
use function defined;
use function strtoupper;

/**
 * Class Configuration
 * @package Bdf\Prime\Indexer\Bundle\DependencyInjection
 *
 * @psalm-suppress PossiblyUndefinedMethod
 * @psalm-suppress UndefinedMethod
 */
class Configuration implements ConfigurationInterface
{
    /**
     * {@inheritdoc}
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('prime_indexer');
        $treeBuilder->getRootNode()
            ->children()
                ->append($this->getElasticsearchNode())
                ->arrayNode('indexes')->scalarPrototype()->end()
            ->end()
        ;

        return $treeBuilder;
    }

    private function getElasticsearchNode(): NodeDefinition
    {
        $root = (new TreeBuilder('elasticsearch'))->getRootNode();

        // Use validate() instead of beforeNormalization() to remove empty values
        // because empty nodes are added after the normalization
        $root->validate()->always(fn (array $config) => array_filter($config, fn ($value) => $value !== '' && $value !== null && $value !== []))->end();

        $root->children()
                ->arrayNode('hosts')->cannotBeEmpty()->scalarPrototype()->end()->end()
                ->arrayNode('connectionParams')
                    ->variablePrototype()->end()
                    ->beforeNormalization()
                        ->ifTrue(static fn(array $v) => isset($v['client']['curl']))
                        ->then(static function (array $v): array {
                            $curlOptions = [];

                            foreach ((array) $v['client']['curl'] as $key => $value) {
                                if (is_string($key)) {
                                    foreach ([$key, 'CURLOPT_' . strtoupper($key)] as $normalizedKey) {
                                        if (defined($normalizedKey)) {
                                            $key = constant($normalizedKey);
                                            break;
                                        }
                                    }
                                }

                                if (is_string($value)) {
                                    foreach ([$value, 'CURL_' . strtoupper($value)] as $normalizedValue) {
                                        if (defined($normalizedValue)) {
                                            $value = constant($normalizedValue);
                                        }
                                    }
                                }

                                $curlOptions[$key] = $value;
                            }

                            $v['client']['curl'] = $curlOptions;

                            return $v;
                        })
                    ->end()
                ->end()
                ->integerNode('retries')->end()
                ->scalarNode('sslCert')->end()
                ->scalarNode('sslKey')->end()
                ->booleanNode('sslVerification')->end()
                ->booleanNode('sniffOnStart')->end()
                ->arrayNode('basicAuthentication')
                    ->scalarPrototype()->end()
                    // Remove http basic auth if the value is ['', ''] (i.e. empty username and password)
                    ->beforeNormalization()->ifTrue(fn (array $v) => array_filter($v) === [])->thenEmptyArray()->end()
                ->end()
            ->end()
        ;

        return $root;
    }
}
