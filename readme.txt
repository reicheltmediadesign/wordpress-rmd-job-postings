=== RMD Job Postings ===
Contributors: reicheltmediadesign
Tags: jobs, career, job posting, structured data, blocks
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Job postings with their own pages, a list block, fallback content while no job is open and JobPosting structured data.

== Description ==

RMD Job Postings manages the open positions of a small business. Every job has its own page; the career page lists the open jobs and switches by itself to general information once the last position is filled.

* Jobs: title, description, employment, salary, location and where to apply. Publishing opens a job, setting it back to draft closes it.
* Validity: an optional "valid through" date closes a job by itself; with automatic extension the date moves on month by month until you close the job.
* Job list: block and shortcode with the open jobs.
* Conditional content: the blocks "Open jobs" and "No open jobs" show their content only while at least one job is open, or while none is.
* Structured data: schema.org JobPosting on the page of every open job, and only there. Closed jobs are left out at once.
* For themes: `rmd_jp_open_jobs()` and `rmd_jp_has_open_jobs()`.

== Installation ==

1. Upload the plugin zip under Plugins → Add New → Upload.
2. Activate the plugin.
3. Fill in organisation and address under Jobs → Settings.
4. Create jobs under Jobs → Add job and insert the blocks "Open jobs" and "No open jobs" on your career page.

== Changelog ==

= 0.1.0 =
* First version: jobs with their own pages, job list, conditional blocks and shortcodes, JobPosting structured data, automatic extension of the validity date, German translation.
