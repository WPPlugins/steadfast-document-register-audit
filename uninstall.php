<?php
/**
 * Uninstall cleanup.
 *
 * The audit is read-only and stores no options or data of its own,
 * so there is nothing to remove. This file exists to make that explicit.
 *
 * @package SteadfastDocumentRegisterAudit
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
