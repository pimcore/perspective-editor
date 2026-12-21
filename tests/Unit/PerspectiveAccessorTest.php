<?php

namespace Pimcore\Bundle\PerspectiveEditorBundle\Tests;


use Pimcore\Bundle\PerspectiveEditorBundle\Services\AbstractAccessor;
use Pimcore\Bundle\PerspectiveEditorBundle\Services\PerspectiveAccessor;
use Codeception\Test\Unit;

class PerspectiveAccessorTest extends Unit
{
    const TREE_STORE = [
        'parentId' => null,
        'autoRoot' => true,
        'id' => 'root',
        'leaf' => false,
        'children' => [
            0 => [
                'id' => 'd9ba24f1-ab27-4a4e-9c67-266b2d1a1674',
                'name' => 'Catalog',
                'type' => 'perspective',
                'writeable' => true,
                'parentId' => 'root',
                'leaf' => false,
                'children' => [
                    0 => [
                        'id' => 'd9d72c19-747b-4a67-933d-e1c47406f105',
                        'type' => 'icon',
                        'leaf' => true,
                        'writeable' => true,
                        'config' => [
                            'iconCls' => null,
                            'icon' => '/bundles/pimcoreadmin/img/flat-white-icons/book.svg'
                        ],
                        'parentId' => 'd9ba24f1-ab27-4a4e-9c67-266b2d1a1674',
                    ],
                    1 => [
                        'id' => '7bb849d2-726d-4865-beb4-4f423e6cb3d1',
                        'type' => 'elementTree',
                        'leaf' => false,
                        'writeable' => true,
                        'parentId' => 'd9ba24f1-ab27-4a4e-9c67-266b2d1a1674',
                        'children' => [
                            0 => [
                                'id' => '5d88a597-900e-449f-95aa-bc59e8885a06',
                                'type' => 'elementTreeElement',
                                'leaf' => true,
                                'config' => [
                                    'type' => 'customview',
                                    'id' => 6,
                                    'position' => 'left',
                                    'expanded' => false,
                                    'hidden' => false,
                                    'sort' => 0
                                ],
                                'writeable' => true,
                                'parentId' => '7bb849d2-726d-4865-beb4-4f423e6cb3d1',
                            ]
                        ]
                    ],
                    2 => [
                        'id' => 'bfe6e35b-d222-4d8e-80ab-6a4fdbbea24a',
                        'type' => 'elementTreeRight',
                        'leaf' => false,
                        'writeable' => true,
                        'parentId' => 'd9ba24f1-ab27-4a4e-9c67-266b2d1a1674',
                        'children' => [
                            0 => [
                                'id' => 'faa2974f-4000-4fa2-8686-8e471479c4de',
                                'type' => 'elementTreeElement',
                                'leaf' => true,
                                'config' => [
                                    'type' => 'asset',
                                    'position' => 'right',
                                    'expanded' => false,
                                    'hidden' => false,
                                    'sort' => 0
                                ],
                                'writeable' => true,
                                'parentId' => 'bfe6e35b-d222-4d8e-80ab-6a4fdbbea24a',
                            ],
                            1 => [
                                'id' => '64ba1fd3-7f39-45c8-8631-a8443f124429',
                                'type' => 'elementTreeElement',
                                'leaf' => true,
                                'config' => [
                                    'type' => 'customview',
                                    'id' => 1,
                                    'position' => 'right',
                                    'expanded' => false,
                                    'hidden' => false,
                                    'sort' => 1
                                ],
                                'writeable' => true,
                                'parentId' => 'bfe6e35b-d222-4d8e-80ab-6a4fdbbea24a',
                            ]
                        ]
                    ],
                    3 => [
                        'id' => '4e45676d-440f-4c4f-a96f-d81896883ff0',
                        'type' => 'dashboard',
                        'leaf' => true,
                        'config' => [],
                        'writeable' => true,
                        'parentId' => 'd9ba24f1-ab27-4a4e-9c67-266b2d1a1674',
                    ],
                    4 => [
                        'id' => 'cfa4be5e-c5de-4dc2-8f96-551a722522f8',
                        'type' => 'toolbar',
                        'leaf' => true,
                        'config' => [
                            'file' => [
                                'hidden' => false,
                                'items' => [
                                    'perspectives' => true,
                                    'dashboards' => true
                                ]
                            ],
                            'marketing' => [
                                'hidden' => true,
                                'items' => [
                                    'reports' => true,
                                    'tagmanagemenet' => true,
                                    'targeting' => true,
                                    'seo' => [
                                        'hidden' => false,
                                        'items' => [
                                            'documents' => true,
                                            'robots' => true,
                                            'httperrors' => true
                                        ]
                                    ]
                                ]
                            ],
                            'ecommerce' => false
                        ],
                        'writeable' => true,
                        'parentId' => 'd9ba24f1-ab27-4a4e-9c67-266b2d1a1674',
                    ]
                ]
            ]
        ]
    ];

    const ERROR_TREE_STORE = [
        'parentId' => null,
        'autoRoot' => true,
        'id' => 'root',
        'leaf' => false,
        'children' => [
            0 => [
                'id' => 'd9ba24f1-ab27-4a4e-9c67-266b2d1a1674',
                'name' => 'Catalog',
                'type' => 'perspective',
                'writeable' => true,
                'parentId' => 'root',
                'leaf' => false,
                'children' => [
                    0 => [
                        'id' => 'd9d72c19-747b-4a67-933d-e1c47406f105',
                        'type' => 'icon',
                        'leaf' => true,
                        'writeable' => true,
                        'config' => [
                            'iconCls' => null,
                            'icon' => '/bundles/pimcoreadmin/img/flat-white-icons/book.svg',
                            'errorTestField' => '1'
                        ],
                        'parentId' => 'd9ba24f1-ab27-4a4e-9c67-266b2d1a1674',
                    ]
                ],
            ]
        ]
    ];

    private AbstractAccessor $accessor;

    protected function setUp(): void
    {
        $this->accessor = new PerspectiveAccessor("");
    }

    public function testConvertTreeStoreToConfiguration()
    {
        $convTreeToConfig = self::getMethod($this->accessor, "convertTreeStoreToConfiguration");
        $config = $convTreeToConfig->invokeArgs($this->accessor, [self::TREE_STORE]);

        $this->assertEquals(4, count($config['Catalog']));

        $elementTree = $config['Catalog']['elementTree'];
        $this->assertEquals(3, count($elementTree));
        $this->assertEquals(6, count($elementTree[0]));
        $this->assertEquals(6, $elementTree[0]['id']);
        $this->assertEquals('asset', $elementTree[1]['type']);
        $this->assertEquals(1, $elementTree[2]['id']);

        $toolbar = $config['Catalog']['toolbar'];
        $this->assertEquals(3, count($toolbar));
        $this->assertEquals(false, $toolbar['ecommerce']);
        $this->assertEquals(false, $toolbar['file']['hidden']);
        $this->assertEquals(2, count($toolbar['file']['items']));
        $this->assertEquals(3, count($toolbar['marketing']['items']['seo']['items']));

    }

    public function testWriteConfiguration()
    {
        $this->accessor->writeConfiguration(self::TREE_STORE, null);
    }

    public function testWriteConfigurationWithError()
    {
        $this->expectException(\Exception::class);
        $this->accessor->writeConfiguration(self::ERROR_TREE_STORE, null);
    }

    private function storeWithIconConfig(array $iconConfig): array
    {
        $store = self::TREE_STORE;
        $store['children'][0]['children'][0]['config'] = $iconConfig;

        return $store;
    }

    private function convert(array $store): array
    {
        $method = self::getMethod($this->accessor, "convertTreeStoreToConfiguration");

        return $method->invokeArgs($this->accessor, [$store]);
    }

    public function testInvalidIconIsRejected()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->convert($this->storeWithIconConfig([
            'iconCls' => null,
            'icon' => '/img/a.svg);"><iframe src=x>',
        ]));
    }

    public function testInvalidIconClsIsRejected()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->convert($this->storeWithIconConfig([
            'iconCls' => 'a" onmouseover="x',
            'icon' => null,
        ]));
    }

    public function testIconClsWithAngleBracketsIsRejected()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->convert($this->storeWithIconConfig(['iconCls' => '<b>', 'icon' => null]));
    }

    public function testScriptSchemeIconIsRejected()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->convert($this->storeWithIconConfig(['iconCls' => null, 'icon' => 'JaVaScRiPt:alert(1)']));
    }

    public function testDataSchemeIconIsRejected()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->convert($this->storeWithIconConfig(['iconCls' => null, 'icon' => 'data:image/svg+xml;base64,AAAA']));
    }

    public function testUnknownIconConfigKeyIsNotStored()
    {
        $config = $this->convert($this->storeWithIconConfig([
            'iconCls' => null,
            'icon' => '/bundles/pimcoreadmin/img/flat-white-icons/book.svg',
            'errorTestField' => '1',
        ]));

        $this->assertArrayNotHasKey('errorTestField', $config['Catalog']);
        $this->assertSame('/bundles/pimcoreadmin/img/flat-white-icons/book.svg', $config['Catalog']['icon']);
        $this->assertNull($config['Catalog']['iconCls']);
    }

    public function testEmptyAndNullIconValuesAreAccepted()
    {
        $config = $this->convert($this->storeWithIconConfig(['iconCls' => null, 'icon' => '']));
        $this->assertSame('', $config['Catalog']['icon']);
        $config = $this->convert($this->storeWithIconConfig(['iconCls' => '', 'icon' => null]));
        $this->assertNull($config['Catalog']['icon']);
    }

    private static function getMethod($class, $name)
    {
        $class = new \ReflectionClass($class);
        $method = $class->getMethod($name);
        $method->setAccessible(true);

        return $method;
    }
}
