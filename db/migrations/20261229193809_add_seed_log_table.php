<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddSeedLogTable extends AbstractMigration {
    /**
     * Change Method.
     *
     * Write your reversible migrations using this method.
     *
     * More information on writing migrations is available here:
     * https://book.cakephp.org/phinx/0/en/migrations.html#the-change-method
     *
     * Remember to call "create()" or "update()" and NOT "save()" when working
     * with the Table class.
     */
    public function change() : void {
        $table = $this->table('seed_log', [
            'collation' => 'utf8mb4_unicode_ci',
        ]);

        $table->addColumn('seeder', 'string', [
                'limit' => 255,
                'null' => false,
            ])
            ->addColumn('executed_at', 'datetime', [
                'null' => false,
            ])
            ->addColumn('inserted_rows', 'integer', [
                'null' => false,
                'signed' => true,
            ])
            ->create();

    }
}
