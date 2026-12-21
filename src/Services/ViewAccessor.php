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

class ViewAccessor extends AbstractAccessor
{
    private const INVALID_SQL_MESSAGE = 'Invalid SQL definition, possible SQL injection?';

    private const IDENTIFIER_PATTERN = '/^[A-Za-z_][A-Za-z0-9_]*$/';

    private const FORBIDDEN_TOKEN_PATTERN = '/;|--|#|\/\*|\*\//';

    private const FORBIDDEN_KEYWORD_PATTERN = '/\b(ALTER|CREATE|DROP|RENAME|TRUNCATE|UPDATE|DELETE|SET|INSERT|REPLACE'
        . '|GRANT|LOAD_FILE|OUTFILE|DUMPFILE|SLEEP|BENCHMARK)\b/i';

    private const QUOTED_LITERAL_PATTERN = '/\'(?:[^\'\\\\]|\\\\.|\'\')*\'|"(?:[^"\\\\]|\\\\.|"")*"/s';

    protected $filename = 'customviews.php';

    private bool $isAdmin = false;

    /**
     * @return array
     */
    public function getAvailableViews()
    {
        $configuration = $this->getConfiguration();
        $availableViews = [];

        if ($configuration) {
            foreach ($configuration['views'] as $view) {
                $availableViews[] = ['id' => $view['id'], 'name' => $view['name'] . ' (Type: '. $view['treetype'] .', Root: '. $view['rootfolder'] .')'];
            }
        }

        return $availableViews;
    }

    /**
     * @param array $treeStore
     *
     * @return array
     */
    protected function convertTreeStoreToConfiguration($treeStore)
    {
        $configuration = [];

        if (isset($treeStore['children'])) {
            foreach ($treeStore['children'] as $child) {
                if (array_key_exists('name', $child['config'])) {
                    $child['config']['name'] = htmlspecialchars($child['config']['name']);
                }

                if (!empty($child['config']['treeContextMenu'])) {
                    foreach (array_keys($child['config']['treeContextMenu']) as $contextMenuEntry) {
                        if (substr($child['config']['treetype'], 0, strlen($contextMenuEntry)) != $contextMenuEntry) {
                            unset($child['config']['treeContextMenu'][$contextMenuEntry]);
                        }
                    }
                }
                $configuration[$child['id']] = $child['config'];
            }
        }

        return $configuration;
    }

    public function getConfiguration(): array
    {
        $views = \Pimcore\CustomView\Config::get();

        if ($views) {
            foreach ($views as $key => $view) {
                if (isset($views[$key]['classes'])) {
                    $views[$key]['classes'] = array_keys($view['classes']);
                }
            }

            return ['views' => $views];
        }

        return [];
    }

    /**
     * Tells the accessor whether the current user is an administrator (default: false, restricted). Only administrators may set or
     * change the SQL fragments (where, having, joins) of custom views.
     */
    public function setIsAdmin(bool $isAdmin): void
    {
        $this->isAdmin = $isAdmin;
    }

    protected function loadStoredViews(): array
    {
        return \Pimcore\CustomView\Config::get() ?: [];
    }

    /**
     * @return void
     *
     * @throws \InvalidArgumentException
     */
    protected function verifySql(array $configuration)
    {
        foreach ($configuration as $viewConfiguration) {
            if (!is_array($viewConfiguration)) {
                continue;
            }

            $fragments = [$viewConfiguration['having'] ?? '', $viewConfiguration['where'] ?? ''];

            $joins = $viewConfiguration['joins'] ?? [];
            if ($joins === '') {
                $joins = [];
            }
            if (!is_array($joins)) {
                throw new \InvalidArgumentException(self::INVALID_SQL_MESSAGE);
            }

            foreach ($joins as $join) {
                if (!is_array($join)) {
                    throw new \InvalidArgumentException(self::INVALID_SQL_MESSAGE);
                }

                $this->verifyJoinName($join['name'] ?? null);
                $this->verifyJoinType($join['type'] ?? null);

                $fragments[] = $join['condition'] ?? '';

                $columns = $join['columns'] ?? '';
                if (is_array($columns)) {
                    foreach ($columns as $alias => $column) {
                        if (is_string($alias) && preg_match(self::IDENTIFIER_PATTERN, $alias) !== 1) {
                            throw new \InvalidArgumentException(self::INVALID_SQL_MESSAGE);
                        }
                        $fragments[] = $column;
                    }
                } else {
                    $fragments[] = $columns;
                }
            }

            foreach ($fragments as $sql) {
                $this->verifySqlFragment($sql);
            }
        }
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function verifySqlFragment(mixed $sql): void
    {
        if ($sql === null || $sql === '') {
            return;
        }

        if (!is_string($sql) && !is_int($sql) && !is_float($sql)) {
            throw new \InvalidArgumentException(self::INVALID_SQL_MESSAGE);
        }

        // quoted literals are data, not SQL syntax: ignore them when looking for forbidden tokens
        $sql = preg_replace(self::QUOTED_LITERAL_PATTERN, ' 0 ', (string) $sql);

        if ($sql === null
            || preg_match('/[\'"]/', $sql) === 1 // unterminated literal
            || preg_match(self::FORBIDDEN_TOKEN_PATTERN, $sql) === 1
            || preg_match(self::FORBIDDEN_KEYWORD_PATTERN, $sql) === 1
        ) {
            throw new \InvalidArgumentException(self::INVALID_SQL_MESSAGE);
        }
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function verifyJoinName(mixed $name): void
    {
        if ($name === null || $name === '' || $name === []) {
            return;
        }

        $identifiers = is_array($name) ? $name : [$name];

        foreach ($identifiers as $alias => $table) {
            if (is_string($alias) && preg_match(self::IDENTIFIER_PATTERN, $alias) !== 1) {
                throw new \InvalidArgumentException(self::INVALID_SQL_MESSAGE);
            }
            if (!is_string($table) || preg_match(self::IDENTIFIER_PATTERN, $table) !== 1) {
                throw new \InvalidArgumentException(self::INVALID_SQL_MESSAGE);
            }
        }
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function verifyJoinType(mixed $type): void
    {
        if ($type === null || $type === '') {
            return;
        }

        if (!is_string($type) || !in_array(strtolower($type), ['left', 'right', 'inner'], true)) {
            throw new \InvalidArgumentException(self::INVALID_SQL_MESSAGE);
        }
    }

    /**
     * Non-administrators may keep the stored SQL fragments of a view, but not add or change them.
     *
     * @throws \InvalidArgumentException
     */
    protected function verifySqlUnchanged(array $configuration): void
    {
        $storedViews = $this->loadStoredViews();

        foreach ($configuration as $key => $viewConfiguration) {
            if (!is_array($viewConfiguration)) {
                continue;
            }

            if (isset($viewConfiguration['id']) && (string) $viewConfiguration['id'] !== (string) $key) {
                throw new \InvalidArgumentException('Only administrators may change SQL settings of custom views');
            }

            $storedView = $storedViews[$key] ?? null;

            foreach (['where', 'having', 'joins'] as $field) {
                $submitted = $this->normalizeSqlValue($viewConfiguration[$field] ?? null);
                $stored = is_array($storedView) ? $this->normalizeSqlValue($storedView[$field] ?? null) : null;
                if ($submitted !== $stored) {
                    throw new \InvalidArgumentException(
                        'Only administrators may change SQL settings of custom views'
                    );
                }
            }
        }
    }

    private function normalizeSqlValue(mixed $value): mixed
    {
        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }

        if (is_string($value)) {
            $value = trim($value);
        }

        if ($value === null || $value === '' || $value === []) {
            return null;
        }

        return $value;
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
        $this->verifySql($configuration);
        if (!$this->isAdmin) {
            $this->verifySqlUnchanged($configuration);
        }
        $this->validateConfig('custom_views', $configuration);
        \Pimcore\CustomView\Config::save($configuration, $deletedRecords);
    }
}
