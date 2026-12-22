<?php
/**
 * טבלאות הסטודיו. בפיילוט הן מחליפות את ה-VPS: עבודות, גרסאות, החלטות ויומן יחידות.
 * כשהשירות יעבור ל-VPS, המחלקות FL_Works ו-FL_Units הן הממשק שיוחלף.
 *
 * @package frameluma-studio
 */

/**
 * SQL של כל הטבלאות. כתוב כך שיעבור גם ב-dbDelta.
 *
 * @param string $p קידומת.
 * @param string $charset collate.
 * @return string[]
 */
function fls_schema_sql( $p, $charset = '' ) {
	return array(
		"CREATE TABLE {$p}fl_stores (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(190) NOT NULL,
  site_url varchar(255) NOT NULL DEFAULT '',
  onboard_step varchar(32) NOT NULL DEFAULT 'reference',
  style_name varchar(190) NOT NULL DEFAULT '',
  style_status varchar(32) NOT NULL DEFAULT 'none',
  style_brief longtext NULL,
  notify_email varchar(190) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id)
) $charset;",
		"CREATE TABLE {$p}fl_members (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  store_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL,
  role varchar(20) NOT NULL,
  status varchar(20) NOT NULL DEFAULT 'active',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY store_user (store_id,user_id),
  KEY user_id (user_id)
) $charset;",
		"CREATE TABLE {$p}fl_invites (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  store_id bigint(20) unsigned NOT NULL,
  email varchar(190) NOT NULL,
  role varchar(20) NOT NULL,
  token_hash char(64) NOT NULL,
  expires_at datetime NOT NULL,
  accepted_by bigint(20) unsigned NULL,
  accepted_at datetime NULL,
  revoked_at datetime NULL,
  created_by bigint(20) unsigned NOT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY token_hash (token_hash),
  KEY store_id (store_id)
) $charset;",
		"CREATE TABLE {$p}fl_grants (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  store_id bigint(20) unsigned NOT NULL,
  kind varchar(20) NOT NULL,
  plan varchar(40) NOT NULL DEFAULT '',
  units int(11) NOT NULL,
  unit_price int(11) NOT NULL DEFAULT 0,
  currency char(3) NOT NULL DEFAULT 'ILS',
  order_id bigint(20) unsigned NULL,
  source_key varchar(120) NOT NULL,
  starts_at datetime NOT NULL,
  expires_at datetime NOT NULL,
  renews_at datetime NULL,
  cancel_at_renewal tinyint(1) NOT NULL DEFAULT 0,
  terms_version varchar(20) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY source_key (source_key),
  KEY store_id (store_id)
) $charset;",
		"CREATE TABLE {$p}fl_ledger (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  store_id bigint(20) unsigned NOT NULL,
  grant_id bigint(20) unsigned NOT NULL,
  type varchar(20) NOT NULL,
  qty int(11) NOT NULL,
  ref_type varchar(20) NOT NULL DEFAULT '',
  ref_id bigint(20) unsigned NOT NULL DEFAULT 0,
  idem_key varchar(120) NOT NULL,
  actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
  note varchar(255) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY idem_key (idem_key),
  KEY store_grant (store_id,grant_id)
) $charset;",
		"CREATE TABLE {$p}fl_works (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  store_id bigint(20) unsigned NOT NULL,
  title varchar(190) NOT NULL,
  sku varchar(80) NOT NULL DEFAULT '',
  status varchar(24) NOT NULL,
  current_version int(11) NOT NULL DEFAULT 0,
  fix_runs int(11) NOT NULL DEFAULT 0,
  grant_id bigint(20) unsigned NOT NULL DEFAULT 0,
  style_name varchar(190) NOT NULL DEFAULT '',
  brief_version int(11) NOT NULL DEFAULT 1,
  source_file varchar(255) NOT NULL DEFAULT '',
  exception_reason varchar(40) NOT NULL DEFAULT '',
  delivered_at datetime NULL,
  delivery_confirmed tinyint(1) NOT NULL DEFAULT 0,
  reminders_sent int(11) NOT NULL DEFAULT 0,
  idem_key varchar(120) NOT NULL,
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY idem_key (idem_key),
  KEY store_status (store_id,status)
) $charset;",
		"CREATE TABLE {$p}fl_versions (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  work_id bigint(20) unsigned NOT NULL,
  version int(11) NOT NULL,
  source_file varchar(255) NOT NULL DEFAULT '',
  result_file varchar(255) NOT NULL DEFAULT '',
  note text NULL,
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY work_version (work_id,version)
) $charset;",
		"CREATE TABLE {$p}fl_decisions (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  work_id bigint(20) unsigned NOT NULL,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  version int(11) NOT NULL,
  decision varchar(20) NOT NULL,
  fix_type varchar(20) NOT NULL DEFAULT '',
  note text NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY work_id (work_id)
) $charset;",
		"CREATE TABLE {$p}fl_leads (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  kind varchar(20) NOT NULL,
  shop_url varchar(255) NOT NULL DEFAULT '',
  contact_pref varchar(20) NOT NULL DEFAULT '',
  contact varchar(190) NOT NULL DEFAULT '',
  name varchar(190) NOT NULL DEFAULT '',
  subject varchar(190) NOT NULL DEFAULT '',
  message text NULL,
  status varchar(20) NOT NULL DEFAULT 'new',
  owner_id bigint(20) unsigned NOT NULL DEFAULT 0,
  follow_note text NULL,
  store_id bigint(20) unsigned NOT NULL DEFAULT 0,
  submit_key varchar(64) NOT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY submit_key (submit_key),
  KEY status (status)
) $charset;",
		"CREATE TABLE {$p}fl_requests (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  store_id bigint(20) unsigned NOT NULL,
  grant_id bigint(20) unsigned NOT NULL DEFAULT 0,
  type varchar(20) NOT NULL,
  qty int(11) NOT NULL DEFAULT 0,
  amount int(11) NOT NULL DEFAULT 0,
  target_plan varchar(40) NOT NULL DEFAULT '',
  status varchar(20) NOT NULL DEFAULT 'open',
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  handled_by bigint(20) unsigned NOT NULL DEFAULT 0,
  note text NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY store_id (store_id)
) $charset;",
		"CREATE TABLE {$p}fl_audit (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
  object_type varchar(20) NOT NULL,
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  action varchar(40) NOT NULL,
  data text NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY object (object_type,object_id)
) $charset;",
	);
}

/** יוצר או מעדכן את הטבלאות. */
function fls_install_schema() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	foreach ( fls_schema_sql( $wpdb->prefix, $wpdb->get_charset_collate() ) as $sql ) {
		dbDelta( $sql );
	}
	update_option( 'fls_db_version', FLS_DB_VERSION );
}
