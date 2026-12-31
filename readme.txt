=== Steadfast Document Register Audit ===
Contributors: steadfastplugins
Tags: document management, media library, duplicate files, audit, pdf
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Audit the documents in your media library: likely duplicates and old versions, files no page links to, and a CSV report. Read-only.

== Description ==

Schools, nonprofits, churches and local organizations accumulate years of policies, forms and handbooks in the WordPress media library. The same document gets uploaded again and again — `policy.pdf`, `policy-v2.pdf`, `policy-final-2024.pdf` — and nobody knows which copy is current, or which files visitors can actually reach.

Steadfast Document Register Audit gives you a clear picture in one screen:

* **Library overview** — document count and total size, broken down by file type (PDF, Word, Excel, PowerPoint, OpenDocument) and upload year.
* **Likely duplicates and old versions** — files whose names differ only by version, date or copy suffixes are grouped together. The newest upload is marked as the likely current version; the rest are flagged as likely old versions, and same-size copies as likely duplicates.
* **Documents not linked from any page** — files no post or page references, so you can link them where they belong or remove the leftovers.
* **Plain-language findings** — every issue explains what it means and what to do about it, sorted by severity.
* **CSV export** — the full audit as a spreadsheet for your records or to share with colleagues.
* **Changelog page** — release history and planned features, right in the plugin.

The audit is **read-only**: it never deletes, moves or renames anything. You stay in control of every file.

Translations are provided by the WordPress.org community via translate.wordpress.org.

== Installation ==

1. Install and activate the plugin.
2. Go to **Media → Document Audit**.
3. Read the report, export the CSV if you want a copy, and work through the findings.

No settings needed. The report is visible to administrators only.

== Frequently Asked Questions ==

= Does this plugin delete or change my files? =

No. The audit only reads attachment information and post content. It never deletes, moves, renames or edits any file or post.

= How does duplicate detection work? =

Filenames are normalized by removing version markers (v2, rev3), date suffixes, and words like "final", "copy" or "副本". Files that reduce to the same core name and extension are grouped as versions of one document. The newest upload is treated as the likely current version. This is a heuristic — always check before removing anything.

= How do you know a document is not linked from any page? =

The plugin scans post and page content for each document's URL or attachment ID, and also counts documents attached to a post. Documents linked only from menus, widgets, theme files or external sites will appear as unreferenced, so review the list before acting.

= Which file types are audited? =

PDF, Microsoft Word/Excel/PowerPoint (old and new formats), OpenDocument (ODT/ODS/ODP), CSV, plain text and RTF. Images, audio and video are not included.

= My library is huge. Will this time out? =

Documents are collected in batches and content is scanned in batches. A safety cap scans the newest 5,000 documents and tells you if the cap was reached.

== Screenshots ==

1. Audit report with key numbers, likely duplicate groups and unreferenced documents.
2. Changelog page with release history and planned features.

== Changelog ==

= 1.0.0 =
* Media library document audit: counts and sizes by file type and upload year.
* Likely duplicate and old-version detection with the newest upload marked as likely current.
* Unreferenced document detection (not linked from any post or page).
* Plain-language findings with suggested actions. Read-only — nothing is deleted.
* CSV export of the full audit.
* Translations are handled by the WordPress.org community (translate.wordpress.org).
