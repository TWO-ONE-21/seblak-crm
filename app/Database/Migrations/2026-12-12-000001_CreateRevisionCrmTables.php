<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRevisionCrmTables extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('notifications')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
                'recipient_role' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'admin',
                ],
                'title' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 140,
                ],
                'message' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                ],
                'link_url' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'default'    => '',
                ],
                'type' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'default'    => 'info',
                ],
                'is_read' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 0,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['recipient_role', 'user_id', 'is_read']);
            $this->forge->createTable('notifications', true);
        }

        if (! $this->db->tableExists('customer_carts')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'cart_json' => [
                    'type' => 'LONGTEXT',
                ],
                'item_count' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'subtotal' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'default'    => 0,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('user_id');
            $this->forge->createTable('customer_carts', true);
        }

        if (! $this->db->tableExists('order_ratings')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'order_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'rating' => [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'unsigned'   => true,
                ],
                'review_text' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('order_id');
            $this->forge->addKey('user_id');
            $this->forge->createTable('order_ratings', true);
        }

        if ($this->db->tableExists('promotions')) {
            $col = $this->db->query("SHOW COLUMNS FROM promotions LIKE 'target_segment'")->getRowArray();
            if ($col && strpos((string) ($col['Type'] ?? ''), 'non_member') === false) {
                $this->db->query(
                    "ALTER TABLE promotions MODIFY COLUMN target_segment ENUM('all','non_member','champions','loyal','potential','at_risk','lost') NOT NULL DEFAULT 'all'"
                );
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('order_ratings', true);
        $this->forge->dropTable('customer_carts', true);
        $this->forge->dropTable('notifications', true);
    }
}
