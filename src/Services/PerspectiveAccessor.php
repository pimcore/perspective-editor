<?php

/**
 * This source file is available under the terms of the
 * Pimcore Open Core License (POCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 *  @copyright  Copyright (c) Pimcore GmbH (https://www.pimcore.com)
 *  @license    Pimcore Open Core License (POCL)
 */

namespace Pimcore\Bundle\PerspectiveEditorBundle\Services;

class PerspectiveAccessor extends AbstractAccessor
{
    protected $filename = 'perspectives.php';

    /**
     * @param array $treeStore
     *
     * @return array
     */
    protected function convertTreeStoreToConfiguration($treeStore)
    {
        $configuration = [];

        foreach ($treeStore['children'] as $child) {
            $name = htmlspecialchars($child['name']);
            $configuration[$name] = [];
            $configuration[$name]['elementTree'] = [];
            foreach ($child['children'] as $index => $element) {
                if ($element['type'] == 'icon') {
                    $iconConfig = is_array($element['config'] ?? null) ? $element['config'] : [];
                    foreach (['icon', 'iconCls'] as $iconKey) {
                        if (array_key_exists($iconKey, $iconConfig)) {
                            $this->assertValidIconValue($name, $iconKey, $iconConfig[$iconKey]);
                            $configuration[$name][$iconKey] = $iconConfig[$iconKey];
                        }
                    }
                } elseif ($element['type'] == 'elementTree') {
                    if (isset($element['children'])) {
                        foreach ($element['children'] as $sortIndex => $grandchild) {
                            if (isset($grandchild['config']['treeContextMenu'])) {
                                foreach (array_keys($grandchild['config']['treeContextMenu']) as $contextMenuEntry) {
                                    if (substr($grandchild['config']['type'], 0, strlen($contextMenuEntry)) != $contextMenuEntry) {
                                        unset($grandchild['config']['treeContextMenu'][$contextMenuEntry]);
                                    }
                                }

                                if ($grandchild['config']['treeContextMenu'] === []) {
                                    unset($grandchild['config']['treeContextMenu']);
                                }
                            }
                            $grandchild['config']['sort'] = $sortIndex;
                            $grandchild['config']['position'] = 'left';
                            $configuration[$name]['elementTree'][] = $grandchild['config'];
                        }
                    }
                } elseif ($element['type'] == 'elementTreeRight') {
                    if (isset($element['children'])) {
                        foreach ($element['children'] as $sortIndex => $grandchild) {
                            if (isset($grandchild['config']['treeContextMenu'])) {
                                foreach (array_keys($grandchild['config']['treeContextMenu']) as $contextMenuEntry) {
                                    if (substr($grandchild['config']['type'], 0, strlen($contextMenuEntry)) != $contextMenuEntry) {
                                        unset($grandchild['config']['treeContextMenu'][$contextMenuEntry]);
                                    }
                                }
                                if ($grandchild['config']['treeContextMenu'] === []) {
                                    unset($grandchild['config']['treeContextMenu']);
                                }
                            }
                            $grandchild['config']['sort'] = $sortIndex;
                            $grandchild['config']['position'] = 'right';
                            $configuration[$name]['elementTree'][] = $grandchild['config'];
                        }
                    }
                } elseif ($element['type'] == 'dashboard') {
                    if (count($element['config']) > 0 || isset($element['children'])) {
                        $configuration[$name]['dashboards'] = [];
                    }

                    if (count($element['config']) > 0) {
                        $configuration[$name]['dashboards']['disabledPortlets'] = $element['config'];
                    }

                    if (isset($element['children'])) {
                        foreach ($element['children'] as $dashboardDefinition) {
                            $configuration[$name]['dashboards']['predefined'][$dashboardDefinition['config']['name'] ?? '']['positions'] = $dashboardDefinition['config']['positions'];
                        }
                    }
                } elseif ($element['type'] == 'toolbar') {
                    if (count($element['config']) > 0 || isset($element['children'])) {
                        $configuration[$name]['toolbar'] = $element['config'];
                    }
                }
            }
        }

        return $configuration;
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function assertValidIconValue(string $perspective, string $key, mixed $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (!is_string($value)) {
            throw new \InvalidArgumentException(
                sprintf('Invalid %s for perspective "%s": value must be a string.', $key, $perspective)
            );
        }

        if ($key === 'iconCls') {
            if (preg_match('/^[A-Za-z0-9_\- ]*$/', $value) !== 1) {
                throw new \InvalidArgumentException(
                    sprintf('Invalid iconCls for perspective "%s": only CSS class names are allowed.', $perspective)
                );
            }

            return;
        }

        if (preg_match('/^[A-Za-z0-9\/_.\-:?=&%#~+]+$/', $value) !== 1) {
            throw new \InvalidArgumentException(
                sprintf('Invalid icon for perspective "%s": only a plain path or URL is allowed.', $perspective)
            );
        }

        $normalized = strtolower(trim($value));
        foreach (['javascript:', 'data:', 'vbscript:'] as $scheme) {
            if (str_starts_with($normalized, $scheme)) {
                throw new \InvalidArgumentException(
                    sprintf('Invalid icon for perspective "%s": the URL scheme is not allowed.', $perspective)
                );
            }
        }
    }

    public function getConfiguration(): array
    {
        $config = \Pimcore\Perspective\Config::get();
        if (is_array($config)) {
            return $config;
        } else {
            return $config->toArray();
        }
    }

    /**
     * @param array $treeStore
     *
     * @return void
     *
     * @throws \Exception
     */
    public function writeConfiguration($treeStore, ?array $deletedRecords)
    {
        $configuration = $this->convertTreeStoreToConfiguration($treeStore);
        $this->validateConfig('perspectives', $configuration);
        \Pimcore\Perspective\Config::save($configuration, $deletedRecords);
    }
}
