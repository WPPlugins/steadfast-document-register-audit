<?php
/**
 * Media-library document audit scanner.
 *
 * Read-only: this class never modifies or deletes attachments.
 *
 * @package SteadfastDocumentRegisterAudit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Scans document attachments and builds the audit report data.
 */
class STDRA_Scanner {

	/**
	 * Document MIME types included in the audit.
	 *
	 * @var string[]
	 */
	private static $document_mimes = array(
		'application/pdf',
		'application/msword',
		'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		'application/vnd.ms-excel',
		'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
		'application/vnd.ms-powerpoint',
		'application/vnd.openxmlformats-officedocument.presentationml.presentation',
		'application/vnd.oasis.opendocument.text',
		'application/vnd.oasis.opendocument.spreadsheet',
		'application/vnd.oasis.opendocument.presentation',
		'text/csv',
		'text/plain',
		'application/rtf',
	);

	/**
	 * Maximum attachments scanned in one run (safety cap for huge libraries).
	 *
	 * @var int
	 */
	const MAX_SCAN = 5000;

	/**
	 * Run the full audit.
	 *
	 * @return array {
	 *     @type array $documents  List of document records.
	 *     @type array $stats      Totals: count, size, by_type, by_year, truncated.
	 *     @type array $groups     Likely-duplicate / old-version groups.
	 *     @type array $unreferenced Documents not linked from any content.
	 * }
	 */
	public static function run() {
		$documents = self::collect_documents();
		$referenced = self::referenced_attachment_ids( $documents );

		foreach ( $documents as $i => $doc ) {
			$documents[ $i ]['referenced'] = isset( $referenced[ $doc['id'] ] );
		}

		return array(
			'documents'    => $documents,
			'stats'        => self::stats( $documents ),
			'groups'       => self::duplicate_groups( $documents ),
			'unreferenced' => array_values(
				array_filter(
					$documents,
					static function ( $doc ) {
						return ! $doc['referenced'];
					}
				)
			),
		);
	}

	/**
	 * Collect document attachments in batches.
	 *
	 * @return array
	 */
	private static function collect_documents() {
		$documents = array();
		$page      = 1;
		$per_page  = 200;

		while ( count( $documents ) < self::MAX_SCAN ) {
			$query = new WP_Query(
				array(
					'post_type'              => 'attachment',
					'post_status'            => 'inherit',
					'post_mime_type'         => self::$document_mimes,
					'posts_per_page'         => $per_page,
					'paged'                  => $page,
					'orderby'                => 'date',
					'order'                  => 'DESC',
					'no_found_rows'          => true,
					'update_post_meta_cache' => true,
					'update_post_term_cache' => false,
				)
			);

			if ( ! $query->posts ) {
				break;
			}

			foreach ( $query->posts as $post ) {
				$file = get_attached_file( $post->ID );
				$size = ( $file && file_exists( $file ) ) ? (int) filesize( $file ) : 0;
				$documents[] = array(
					'id'        => (int) $post->ID,
					'title'     => get_the_title( $post ),
					'filename'  => $file ? basename( $file ) : basename( (string) get_post_meta( $post->ID, '_wp_attached_file', true ) ),
					'url'       => (string) wp_get_attachment_url( $post->ID ),
					'mime'      => (string) $post->post_mime_type,
					'ext'       => strtolower( pathinfo( $file ? $file : '', PATHINFO_EXTENSION ) ),
					'size'      => $size,
					'uploaded'  => (string) $post->post_date,
					'year'      => (int) substr( (string) $post->post_date, 0, 4 ),
					'parent'    => (int) $post->post_parent,
					'core_name' => self::normalize_name( $file ? basename( $file ) : '' ),
				);
			}

			if ( count( $query->posts ) < $per_page ) {
				break;
			}
			++$page;
		}

		return $documents;
	}

	/**
	 * Aggregate statistics.
	 *
	 * @param array $documents Document records.
	 * @return array
	 */
	private static function stats( $documents ) {
		$stats = array(
			'count'     => count( $documents ),
			'size'      => 0,
			'by_type'   => array(),
			'by_year'   => array(),
			'truncated' => count( $documents ) >= self::MAX_SCAN,
		);
		foreach ( $documents as $doc ) {
			$stats['size'] += $doc['size'];
			$type = $doc['ext'] ? strtoupper( $doc['ext'] ) : 'OTHER';
			$stats['by_type'][ $type ] = isset( $stats['by_type'][ $type ] ) ? $stats['by_type'][ $type ] + 1 : 1;
			if ( $doc['year'] ) {
				$stats['by_year'][ $doc['year'] ] = isset( $stats['by_year'][ $doc['year'] ] ) ? $stats['by_year'][ $doc['year'] ] + 1 : 1;
			}
		}
		arsort( $stats['by_type'] );
		krsort( $stats['by_year'] );
		return $stats;
	}

	/**
	 * Normalize a filename to its "core" name for duplicate detection:
	 * lowercase, strip extension, version/date/copy suffixes and separators.
	 *
	 * @param string $filename Original filename.
	 * @return string
	 */
	public static function normalize_name( $filename ) {
		$name = strtolower( pathinfo( $filename, PATHINFO_FILENAME ) );
		$name = urldecode( $name );
		// Remove bracketed copy markers: (1), [2], （副本）.
		$name = preg_replace( '/[\(\[（][^\)\]）]*[\)\]）]/u', ' ', $name );
		// Separators to spaces.
		$name = str_replace( array( '-', '_', '.', '+' ), ' ', $name );
		// Remove trailing version / date / copy tokens, repeatedly.
		$patterns = array(
			'/\b(v|ver|version|rev|r)\s*\d+(\.\d+)*\b/u',
			'/\b(final|copy|duplicate|new|old|latest|updated|draft)\b/u',
			'/(副本|複本|最終版|定稿|新版|舊版|更新版)/u',
			'/\b(19|20)\d{2}([-\/ ]?(0[1-9]|1[0-2])([-\/ ]?([0-2]\d|3[01]))?)?\b/u',
			'/\b\d{4}\d{2}\d{2}\b/u',
			'/\b\d+\b/u',
		);
		foreach ( $patterns as $pattern ) {
			$name = preg_replace( $pattern, ' ', $name );
		}
		$name = preg_replace( '/\s+/u', ' ', $name );
		return trim( $name );
	}

	/**
	 * Group documents whose core names match (same extension family).
	 * The newest upload in each group is treated as the likely current
	 * version; the rest are likely old versions. Same core name + same
	 * file size is flagged as a likely exact duplicate.
	 *
	 * @param array $documents Document records.
	 * @return array List of groups, largest first.
	 */
	private static function duplicate_groups( $documents ) {
		$by_core = array();
		foreach ( $documents as $doc ) {
			if ( '' === $doc['core_name'] ) {
				continue;
			}
			$key = $doc['core_name'] . '|' . $doc['ext'];
			$by_core[ $key ][] = $doc;
		}

		$groups = array();
		foreach ( $by_core as $docs ) {
			if ( count( $docs ) < 2 ) {
				continue;
			}
			usort(
				$docs,
				static function ( $a, $b ) {
					return strcmp( $b['uploaded'], $a['uploaded'] );
				}
			);
			$sizes = array();
			foreach ( $docs as $i => $doc ) {
				$docs[ $i ]['is_newest']       = ( 0 === $i );
				$docs[ $i ]['exact_duplicate'] = $doc['size'] > 0 && isset( $sizes[ $doc['size'] ] );
				$sizes[ $doc['size'] ]         = true;
			}
			$groups[] = array(
				'core_name' => $docs[0]['core_name'],
				'ext'       => $docs[0]['ext'],
				'documents' => $docs,
				'wasted'    => array_sum( array_column( array_slice( $docs, 1 ), 'size' ) ),
			);
		}

		usort(
			$groups,
			static function ( $a, $b ) {
				return count( $b['documents'] ) - count( $a['documents'] );
			}
		);
		return $groups;
	}

	/**
	 * Find which of the given attachments are referenced by post content
	 * (by URL or attachment ID in block markup) or attached to a post.
	 *
	 * Content is scanned in batches and only ID/URL needles are matched,
	 * so memory stays bounded on large sites.
	 *
	 * @param array $documents Document records.
	 * @return array Map of attachment ID => true.
	 */
	private static function referenced_attachment_ids( $documents ) {
		global $wpdb;

		$referenced = array();
		$needles    = array(); // needle string => attachment ID.
		foreach ( $documents as $doc ) {
			if ( $doc['parent'] > 0 ) {
				$referenced[ $doc['id'] ] = true;
			}
			if ( $doc['url'] ) {
				$needles[ $doc['url'] ] = $doc['id'];
				// Also match the path-only form used after domain migrations.
				$path = wp_parse_url( $doc['url'], PHP_URL_PATH );
				if ( $path ) {
					$needles[ $path ] = $doc['id'];
				}
			}
			// Block markup references: "id":123 or data-id="123".
			$needles[ '"id":' . $doc['id'] ]    = $doc['id'];
			$needles[ 'data-id="' . $doc['id'] ] = $doc['id'];
		}

		if ( ! $needles ) {
			return $referenced;
		}

		$batch = 200;
		$last  = 0;
		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Batched read-only content scan; caching thousands of post contents would be worse.
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT ID, post_content FROM {$wpdb->posts}
					 WHERE ID > %d AND post_status IN ('publish','draft','pending','private','future')
					 AND post_type NOT IN ('attachment','revision','nav_menu_item')
					 ORDER BY ID ASC LIMIT %d",
					$last,
					$batch
				)
			);
			if ( ! $rows ) {
				break;
			}
			foreach ( $rows as $row ) {
				$last = (int) $row->ID;
				if ( '' === $row->post_content ) {
					continue;
				}
				foreach ( $needles as $needle => $att_id ) {
					if ( isset( $referenced[ $att_id ] ) ) {
						continue;
					}
					if ( false !== strpos( $row->post_content, $needle ) ) {
						$referenced[ $att_id ] = true;
					}
				}
				if ( count( $referenced ) >= count( $documents ) ) {
					break 2;
				}
			}
		} while ( count( $rows ) === $batch );

		return $referenced;
	}
}
