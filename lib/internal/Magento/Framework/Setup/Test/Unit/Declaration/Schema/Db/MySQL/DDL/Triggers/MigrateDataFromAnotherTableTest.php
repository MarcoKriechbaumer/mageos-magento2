<?php
/**
 * Copyright 2026 Mage-OS
 * All Rights Reserved.
 */
declare(strict_types=1);

namespace Magento\Framework\Setup\Test\Unit\Declaration\Schema\Db\MySQL\DDL\Triggers;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Setup\Declaration\Schema\Db\MySQL\DDL\Triggers\MigrateDataFromAnotherTable;
use Magento\Framework\Setup\Declaration\Schema\Dto\Column;
use Magento\Framework\Setup\Declaration\Schema\Dto\Table;
use Magento\Framework\Setup\Declaration\Schema\ElementHistory;
use PHPUnit\Framework\TestCase;

class MigrateDataFromAnotherTableTest extends TestCase
{
    public function testCopiesOnlySharedColumnsByName(): void
    {
        $newColumns = [];
        foreach (['entity_id', 'title', 'sku', 'created_at'] as $name) {
            $newColumns[$name] = $this->createStub(Column::class);
        }
        $table = new Table(
            'vendor_module_entry',
            'table',
            'vendor_module_entry',
            'default',
            'innodb',
            'utf8mb4',
            'utf8mb4_general_ci',
            'migrateDataFromAnotherTable(vendor_module_item)',
            null,
            $newColumns
        );
        $sharedColumns = ['entity_id', 'title', 'sku'];

        $select = $this->createMock(Select::class);
        $select->expects($this->once())
            ->method('from')
            ->with('vendor_module_item', $sharedColumns)
            ->willReturnSelf();

        $adapter = $this->createMock(AdapterInterface::class);
        $adapter->method('describeTable')
            ->with('vendor_module_item')
            ->willReturn(['entity_id' => [], 'sku' => [], 'legacy_flag' => [], 'title' => []]);
        $adapter->method('select')->willReturn($select);
        $adapter->expects($this->once())
            ->method('insertFromSelect')
            ->with($select, 'vendor_module_entry', $sharedColumns)
            ->willReturn('INSERT INTO ...');
        $adapter->expects($this->once())
            ->method('query')
            ->with('INSERT INTO ...');

        $resourceConnection = $this->createMock(ResourceConnection::class);
        $resourceConnection->method('getTableName')->with('vendor_module_item')->willReturn('vendor_module_item');
        $resourceConnection->method('getConnection')->with('default')->willReturn($adapter);

        $trigger = new MigrateDataFromAnotherTable($resourceConnection);
        $trigger->getCallback(new ElementHistory($table))();
    }
}
