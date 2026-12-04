<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNotificationsAndCommunications extends Migration
{
    private const TEMPLATES = [
        ['transaction_assigned', 'Transactions', 'New Transaction Assignment: {number}', 'Transaction {number} ({subject}) has been assigned to you.', 'normal'],
        ['transaction_reassigned', 'Transactions', 'Transaction Reassigned: {number}', 'Transaction {number} has been reassigned to {assignee}.', 'normal'],
        ['transaction_status', 'Transactions', 'Transaction Status Update: {number}', 'Transaction {number} status changed to {status}.', 'normal'],
        ['document_endorsed', 'Documents', 'Document Endorsed: {number}', 'Document {number} ({title}) has been endorsed to your office.', 'normal'],
        ['document_approval', 'Documents', 'Document Approval Request: {number}', 'Document {number} ({title}) requires your approval.', 'high'],
        ['document_rejected', 'Documents', 'Document Rejected: {number}', 'Document {number} ({title}) was rejected or returned.', 'high'],
        ['deadline_reminder', 'SLA', 'Deadline Reminder: {number}', 'Transaction {number} is approaching its SLA deadline ({due_at}).', 'high'],
        ['overdue_transaction', 'SLA', 'Overdue Transaction: {number}', 'Transaction {number} is past its SLA deadline.', 'urgent'],
        ['new_announcement', 'Announcements', 'New Announcement: {title}', '{title} has been published.', 'normal'],
        ['new_message', 'Messages', 'New Internal Message from {sender}', 'Subject: {subject}', 'normal'],
        ['account_activation', 'System', 'Account Activated', 'Your account ({username}) has been activated.', 'normal'],
        ['password_reset', 'System', 'Password Reset Notice', 'Your password was reset by an administrator.', 'high'],
        ['system_maintenance', 'System', 'System Maintenance Notice', '{message}', 'high'],
    ];

    public function up()
    {
        if (! $this->db->tableExists('sys_notification_templates')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'template_key'     => ['type' => 'VARCHAR', 'constraint' => 60],
                'category'         => ['type' => 'VARCHAR', 'constraint' => 50],
                'title_template'   => ['type' => 'VARCHAR', 'constraint' => 240],
                'body_template'    => ['type' => 'TEXT'],
                'email_subject'    => ['type' => 'VARCHAR', 'constraint' => 240, 'null' => true],
                'email_body'       => ['type' => 'TEXT', 'null' => true],
                'sms_body'         => ['type' => 'VARCHAR', 'constraint' => 320, 'null' => true],
                'default_priority' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
                'active'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('template_key', 'uq_sys_notif_tpl_key');
            $this->forge->createTable('sys_notification_templates', true);

            $now = gmdate('Y-m-d H:i:s');
            foreach (self::TEMPLATES as [$key, $cat, $title, $body, $prio]) {
                $this->db->table('sys_notification_templates')->insert([
                    'template_key'     => $key,
                    'category'         => $cat,
                    'title_template'   => $title,
                    'body_template'    => $body,
                    'email_subject'    => $title,
                    'email_body'       => $body,
                    'sms_body'         => $body,
                    'default_priority' => $prio,
                    'active'           => 1,
                    'updated_at'       => $now,
                ]);
            }
        }

        if (! $this->db->tableExists('sys_notifications')) {
            $this->forge->addField([
                'id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'category'     => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'System'],
                'type_key'     => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'general'],
                'priority'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
                'title'        => ['type' => 'VARCHAR', 'constraint' => 240],
                'message'      => ['type' => 'TEXT'],
                'link_url'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'related_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'related_id'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
                'created_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'send_email'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'send_sms'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('sys_notifications', true);
        }

        if (! $this->db->tableExists('sys_notification_recipients')) {
            $this->forge->addField([
                'id'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'notification_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'user_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'office_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'is_read'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'read_at'         => ['type' => 'DATETIME', 'null' => true],
                'is_archived'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'archived_at'     => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['user_id', 'is_read', 'is_archived'], false, false, 'idx_notif_recip_user');
            $this->forge->addForeignKey('notification_id', 'sys_notifications', 'id', 'CASCADE', 'CASCADE', 'fk_notif_recip_notif');
            $this->forge->createTable('sys_notification_recipients', true);
        }

        if (! $this->db->tableExists('sys_announcements')) {
            $this->forge->addField([
                'id'                    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'title'                 => ['type' => 'VARCHAR', 'constraint' => 240],
                'body'                  => ['type' => 'TEXT'],
                'category'              => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'General'],
                'priority'              => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
                'audience_type'         => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'all'],
                'audience_targets_json' => ['type' => 'TEXT', 'null' => true],
                'publish_at'            => ['type' => 'DATETIME', 'null' => true],
                'expires_at'            => ['type' => 'DATETIME', 'null' => true],
                'status'                => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'draft'],
                'is_featured'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_pinned'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'attachment_path'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'attachment_name'       => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
                'created_by'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'published_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'            => ['type' => 'DATETIME', 'null' => true],
                'updated_at'            => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'            => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['status', 'is_pinned', 'publish_at'], false, false, 'idx_ann_status');
            $this->forge->createTable('sys_announcements', true);
        }

        if (! $this->db->tableExists('sys_announcement_reads')) {
            $this->forge->addField([
                'id'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'announcement_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'user_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'read_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['announcement_id', 'user_id'], 'uq_ann_read');
            $this->forge->addForeignKey('announcement_id', 'sys_announcements', 'id', 'CASCADE', 'CASCADE', 'fk_ann_read_ann');
            $this->forge->createTable('sys_announcement_reads', true);
        }

        if (! $this->db->tableExists('sys_message_threads')) {
            $this->forge->addField([
                'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'thread_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'direct'],
                'subject'     => ['type' => 'VARCHAR', 'constraint' => 240],
                'created_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('sys_message_threads', true);
        }

        if (! $this->db->tableExists('sys_message_participants')) {
            $this->forge->addField([
                'id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'thread_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'user_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'office_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'folder'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'inbox'],
                'last_read_at' => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['user_id', 'folder'], false, false, 'idx_msg_part_user');
            $this->forge->addForeignKey('thread_id', 'sys_message_threads', 'id', 'CASCADE', 'CASCADE', 'fk_msg_part_thread');
            $this->forge->createTable('sys_message_participants', true);
        }

        if (! $this->db->tableExists('sys_messages')) {
            $this->forge->addField([
                'id'                => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'thread_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'parent_message_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
                'sender_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'sender_office_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'body'              => ['type' => 'TEXT'],
                'is_draft'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'forwarded_from_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['thread_id', 'created_at'], false, false, 'idx_msg_thread');
            $this->forge->addForeignKey('thread_id', 'sys_message_threads', 'id', 'CASCADE', 'CASCADE', 'fk_msg_thread');
            $this->forge->createTable('sys_messages', true);
        }

        if (! $this->db->tableExists('sys_message_attachments')) {
            $this->forge->addField([
                'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'message_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'original_name' => ['type' => 'VARCHAR', 'constraint' => 200],
                'storage_key'   => ['type' => 'VARCHAR', 'constraint' => 80],
                'mime_type'     => ['type' => 'VARCHAR', 'constraint' => 100],
                'file_size'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addForeignKey('message_id', 'sys_messages', 'id', 'CASCADE', 'CASCADE', 'fk_msg_att_msg');
            $this->forge->createTable('sys_message_attachments', true);
        }

        if (! $this->db->tableExists('sys_message_receipts')) {
            $this->forge->addField([
                'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'message_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'read_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['message_id', 'user_id'], 'uq_msg_receipt');
            $this->forge->addForeignKey('message_id', 'sys_messages', 'id', 'CASCADE', 'CASCADE', 'fk_msg_rcpt_msg');
            $this->forge->createTable('sys_message_receipts', true);
        }

        // Register Communications sidebar category & menus
        $cat = $this->db->table('user_menu_category')->where('menu_category', 'Communications')->get()->getRowArray();
        if ($cat === null) {
            $this->db->table('user_menu_category')->insert(['menu_category' => 'Communications']);
            $catId = (int) $this->db->insertID();
        } else {
            $catId = (int) $cat['id'];
        }
        $roles = $this->db->table('user_role')->get()->getResultArray();
        foreach ($roles as $r) {
            if ($this->db->table('user_access')->where(['role_id' => $r['id'], 'menu_category_id' => $catId])->countAllResults() === 0) {
                $this->db->table('user_access')->insert(['role_id' => $r['id'], 'menu_category_id' => $catId]);
            }
        }
        $menus = [
            ['Notifications', 'notifications', 'bell'],
            ['Announcements', 'announcements', 'volume-2'],
            ['Message Board', 'messages', 'mail'],
            ['Executive Dashboard', 'executive-dashboard', 'bar-chart-2'],
        ];
        foreach ($menus as [$title, $url, $icon]) {
            $m = $this->db->table('user_menu')->where('url', $url)->get()->getRowArray();
            if ($m === null) {
                $this->db->table('user_menu')->insert(['menu_category' => $catId, 'title' => $title, 'url' => $url, 'icon' => $icon, 'parent' => 0]);
                $mId = (int) $this->db->insertID();
            } else {
                $mId = (int) $m['id'];
            }
            foreach ($roles as $r) {
                if ($this->db->table('user_access')->where(['role_id' => $r['id'], 'menu_id' => $mId])->countAllResults() === 0) {
                    $this->db->table('user_access')->insert(['role_id' => $r['id'], 'menu_id' => $mId]);
                }
            }
        }
    }

    public function down()
    {
        foreach (['sys_message_receipts', 'sys_message_attachments', 'sys_messages', 'sys_message_participants', 'sys_message_threads', 'sys_announcement_reads', 'sys_announcements', 'sys_notification_recipients', 'sys_notifications', 'sys_notification_templates'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
