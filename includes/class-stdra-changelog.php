<?php
/**
 * Changelog and roadmap data shown on the Changelog tab.
 *
 * To release a new version: prepend an entry to releases() and keep
 * readme.txt's Changelog section in sync.
 *
 * @package SteadfastDocumentRegisterAudit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Release history and planned features (informational only).
 */
class STDRA_Changelog {

	/**
	 * Released versions, newest first.
	 *
	 * @return array<int,array{version:string,date:string,items:string[]}>
	 */
	public static function releases() {
		return array(
			array(
				'version' => '1.0.0',
				'date'    => '2026-12-17',
				'items'   => array(
					__( 'Media library document audit: counts and sizes for PDF, Office and OpenDocument files, broken down by file type and upload year.', 'steadfast-document-register-audit' ),
					__( 'Likely duplicate and old-version detection: files whose names differ only by version, date or copy suffixes are grouped, with the newest upload marked as the likely current version.', 'steadfast-document-register-audit' ),
					__( 'Unreferenced document detection: documents not linked from any post or page are listed, so you can tell which files visitors can actually reach.', 'steadfast-document-register-audit' ),
					__( 'Plain-language findings with suggested actions, sorted by severity. The audit is read-only — nothing is ever deleted for you.', 'steadfast-document-register-audit' ),
					__( 'CSV export of the full audit for your records or to share with colleagues.', 'steadfast-document-register-audit' ),
					__( 'Translations are provided by the WordPress.org community via translate.wordpress.org.', 'steadfast-document-register-audit' ),
				),
			),
		);
	}

	/**
	 * Planned features, shown for information only.
	 *
	 * @return array<int,array{title:string,description:string}>
	 */
	public static function upcoming() {
		return array(
			array(
				'title'       => __( 'Permanent link to the current version', 'steadfast-document-register-audit' ),
				'description' => __( 'One stable link per document that always points to the latest version, so pages across the site never link to an outdated file.', 'steadfast-document-register-audit' ),
			),
			array(
				'title'       => __( 'Old versions marked superseded automatically', 'steadfast-document-register-audit' ),
				'description' => __( 'When a new version is uploaded, previous versions are clearly marked as superseded instead of sitting in the library looking current.', 'steadfast-document-register-audit' ),
			),
			array(
				'title'       => __( 'Owner and review date for every document', 'steadfast-document-register-audit' ),
				'description' => __( 'Assign a responsible person and a review date to each policy, form or handbook in the register.', 'steadfast-document-register-audit' ),
			),
			array(
				'title'       => __( 'Review reminders before documents go stale', 'steadfast-document-register-audit' ),
				'description' => __( 'Owners get a reminder before a document passes its review date, so policies are checked on schedule instead of after someone complains.', 'steadfast-document-register-audit' ),
			),
		);
	}
}
