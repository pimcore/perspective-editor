<?php

namespace Pimcore\Bundle\PerspectiveEditorBundle\Tests;


use Pimcore\Bundle\PerspectiveEditorBundle\Services\AbstractAccessor;
use Pimcore\Bundle\PerspectiveEditorBundle\Services\ViewAccessor;
use Codeception\Test\Unit;

class ViewAccessorTest extends Unit
{
    const TREE_STORE = [
        'parentId' => null,
        'autoRoot' => true,
        'id' => 'root',
        'leaf' => false,
        'children' => [
            0 => [
                'id' => 1,
                'name' => 'view',
                'type' => 'view',
                'leaf' => true,
                'writeable' => true,
                'config' => [
                    'treetype' => 'object',
                    'name' => 'Cars',
                    'condition' => null,
                    'icon' => '/bundles/pimcoreadmin/img/flat-white-icons/automotive.svg',
                    'id' => 1,
                    'rootfolder' => '/Product Data/Cars',
                    'showroot' => false,
                    'classes' => '0',
                    'position' => 'left',
                    'sort' => '3',
                    'expanded' => true,
                    'writeable' => true,
                    'treeContextMenu' => [
                        'object' => [
                            'items' => [
                                'add' => true,
                                'addFolder' => true,
                                'importCsv' => true,
                                'cut' => true,
                            ]
                        ],
                    ]
                ],
                'parentId' => 'root'
            ]
        ]
    ];

    const ERROR_TREE_STORE = [
        'leaf' => false,
        'children' => [
            0 => [
                'id' => 1,
                'name' => 'view',
                'type' => 'view',
                'leaf' => true,
                'writeable' => true,
                'config' => [
                    'treetype' => 'object',
                    'errorTestField' => 1,
                ],
                'parentId' => 'root'
            ]
        ]
    ];

    private AbstractAccessor $accessor;

    protected function setUp(): void {
        $this->accessor = new ViewAccessor("");
    }

    public function testConvertTreeStoreToConfiguration()
    {
        $convTreeToConfig =  self::getMethod($this->accessor, "convertTreeStoreToConfiguration");
        $config = $convTreeToConfig->invokeArgs($this->accessor, [self::TREE_STORE]);

        $this->assertEquals(13, count($config[1]));
        $this->assertEquals('object', $config[1]['treetype']);
        $this->assertEquals(4, count($config[1]['treeContextMenu']['object']['items']));
        $this->assertEquals(true, $config[1]['treeContextMenu']['object']['items']['addFolder']);
    }

    public function testWriteConfiguration() {
        $this->accessor->writeConfiguration(self::TREE_STORE, null);
    }

    public function testWriteConfigurationWithError() {
        $this->expectException(\Exception::class);
        $this->accessor->writeConfiguration(self::ERROR_TREE_STORE, null);
    }

    private function verify(array $config): void
    {
        $m = self::getMethod($this->accessor, 'verifySql');
        $m->invokeArgs($this->accessor, [[1 => $config]]);
    }

    public static function badSqlProvider(): array
    {
        $j = ['type' => 'left', 'name' => ['a' => 'b'], 'condition' => '1=1', 'columns' => []];

        return [
            'insert' => [['where' => "INSERT INTO users (name) VALUES ('x')"]],
            'semicolon' => [['where' => 'o_published = 1; SELECT 1']],
            'tab' => [['where' => "UPDATE\tusers"]],
            'having replace' => [['having' => "REPLACE\nINTO x"]],
            'comment' => [['where' => 'o_published = 1 -- x']],
            'join condition' => [['joins' => [array_merge($j, ['condition' => 'UPDATE users SET admin=1'])]]],
            'join columns' => [['joins' => [array_merge($j, ['columns' => ['SLEEP(5)']])]]],
            'join columns alias key' => [['joins' => [array_merge($j, ['columns' => ['a, (SELECT 1) AS x' => 'col']])]]],
            'join name' => [['joins' => [array_merge($j, ['name' => ['a b' => 'b']])]]],
        ];
    }

    /**
     * @dataProvider badSqlProvider
     */
    public function testVerifySqlRejects(array $config)
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->verify($config);
    }

    public function testVerifySqlAcceptsPlainConditions()
    {
        $this->verify(['where' => 'o_published = 1', 'having' => "myField LIKE '%x%'"]);
        $this->assertTrue(true);
    }

    public function testVerifySqlAcceptsTokensInsideQuotedLiterals()
    {
        $this->verify(['where' => "sku = 'A#1'", 'having' => "status = 'UPDATE' OR note = 'a -- b'"]);
        $this->assertTrue(true);
    }

    public function testVerifySqlStillRejectsPayloadAfterQuotedLiteral()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->verify(['where' => "sku = 'A#1' OR 1=1; DROP TABLE users"]);
    }

    public function testVerifySqlRejectsCommentAfterQuotedLiteral()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->verify(['where' => "sku = 'A' -- 'b'"]);
    }

    private function storeWith(array $sql, string $name = 'Cars'): array
    {
        $store = self::TREE_STORE;
        $store['children'][0]['config'] = array_merge($store['children'][0]['config'], $sql, ['name' => $name]);

        return $store;
    }

    private function nonAdmin(): ViewAccessor
    {
        $a = new class("") extends ViewAccessor {
            protected function loadStoredViews(): array
            {
                return [1 => ['id' => 1, 'name' => 'Cars', 'where' => 'o_published = 1']];
            }
        };
        if (!method_exists($a, 'setIsAdmin')) {
            $this->fail('ViewAccessor::setIsAdmin() missing');
        }
        $a->setIsAdmin(false);

        return $a;
    }

    public static function nonAdminBadProvider(): array
    {
        $j = ['type' => 'left', 'name' => ['a' => 'b'], 'condition' => '1=1', 'columns' => []];

        return [
            'changed where' => [['where' => 'o_published = 0']],
            'new having' => [['where' => 'o_published = 1', 'having' => 'x = 1']],
            'new joins' => [['where' => 'o_published = 1', 'joins' => [$j]]],
        ];
    }

    /**
     * @dataProvider nonAdminBadProvider
     */
    public function testNonAdminCannotChangeSql(array $sql)
    {
        $a = $this->nonAdmin();
        $this->expectException(\InvalidArgumentException::class);
        $a->writeConfiguration($this->storeWith($sql), null);
    }

    public static function nonAdminClearProvider(): array
    {
        return [
            'where removed' => [[]],
            'where emptied' => [['where' => '']],
        ];
    }

    /**
     * @dataProvider nonAdminClearProvider
     */
    public function testNonAdminCannotClearStoredSql(array $sql)
    {
        $a = $this->nonAdmin();
        $this->expectException(\InvalidArgumentException::class);
        $a->writeConfiguration($this->storeWith($sql), null);
    }

    public function testNonAdminCanKeepSqlAndChangeName()
    {
        $a = $this->nonAdmin();
        $a->writeConfiguration($this->storeWith(['where' => 'o_published = 1'], 'Renamed'), null);
        $this->assertTrue(true);
    }

    public function testNonAdminCannotPairKeyWithAnotherViewsId()
    {
        $a = $this->nonAdmin();
        $store = $this->storeWith(['where' => 'o_published = 1']);
        $store['children'][0]['id'] = 2;
        $this->expectException(\InvalidArgumentException::class);
        $a->writeConfiguration($store, null);
    }

    public function testDefaultFailsClosedForSqlChanges()
    {
        $a = new class("") extends ViewAccessor {
            protected function loadStoredViews(): array
            {
                return [];
            }
        };
        $this->expectException(\InvalidArgumentException::class);
        $a->writeConfiguration($this->storeWith(['where' => 'o_published = 1']), null);
    }

    public function testAdminCanSetPlainCondition()
    {
        $a = new class("") extends ViewAccessor {
            protected function loadStoredViews(): array
            {
                return [];
            }
        };
        $a->setIsAdmin(true);
        $a->writeConfiguration($this->storeWith(['where' => 'o_published = 1']), null);
        $this->assertTrue(true);
    }

    private static function getMethod($class, $name)
    {
        $class = new \ReflectionClass($class);
        $method = $class->getMethod($name);
        $method->setAccessible(true);

        return $method;
    }
}
