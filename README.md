# RMD Job Postings

WordPress plugin for the open positions of a small business. Every job has its own page, the career page lists the open jobs, and once the last position is filled the page switches by itself to general information. Search engines get schema.org `JobPosting` data for open jobs only.

## Features

- **Jobs** with their own pages: title, description, employment, salary, location and where to apply.
- **Open or closed in one step**: publishing opens a job, setting it back to draft closes it. Nothing else has to be changed on the site.
- **Valid through**: an optional date closes a job by itself. With automatic extension the date moves on month by month, so search engines always see a concrete date until you close the job.
- **Job list** as a block and a shortcode.
- **Conditional content**: two container blocks show their content only while at least one job is open, or only while none is. That is how the career page switches to general information.
- **Structured data**: `JobPosting` on the page of every open job, and only there. Closed and expired jobs are left out at once.
- Translated into German.

## Usage

### Jobs

Create a position under **Jobs → Add job**. The description is the normal editor content; the box **Job details** below it holds the rest:

| Field | Meaning |
| --- | --- |
| Employment | Full-time, part-time and so on; several can be ticked. |
| Valid through | Last day the job is open. Empty means no end date. |
| Extend automatically | Moves the date on by one month whenever it is less than a week away. The job then only ends when it is set back to draft. |
| Salary | Optional: one amount or a range, per hour, day, week, month or year. |
| Location | Only if the job is somewhere else than the address in the settings. |
| Apply via | Web address of a form or an e-mail address for the "Apply now" button. Empty uses the one from the settings. |

The excerpt is the short text in the job list. "Order" (page attributes) sorts the list; jobs with the same number are sorted by title.

The job list in the backend shows the state of every job: **Open**, **Expired** (published, but past its date) or **Closed** (draft).

### Career page

1. Insert the block **Open jobs**. Put an introduction and the block **Job list** into it. All of this only shows while at least one job is open.
2. Insert the block **No open jobs** and write the general information into it, for example how you work and that unsolicited applications are welcome. This only shows while no job is open.

Anything outside the two containers always shows.

### Blocks and shortcodes

| Block | Shortcode | Shows |
| --- | --- | --- |
| Job list (`rmd/job-list`) | `[rmd_jobs]` | The open jobs, each with a link to its page. Nothing while no job is open. |
| Open jobs (`rmd/jobs-open`) | `[rmd_jobs_open] … [/rmd_jobs_open]` | Its content while at least one job is open. |
| No open jobs (`rmd/jobs-none`) | `[rmd_jobs_none] … [/rmd_jobs_none]` | Its content while no job is open. |

Attributes of `[rmd_jobs]`:

| Attribute | Default | Meaning |
| --- | --- | --- |
| `heading` | `3` | Heading level of the job titles (2 to 4). |
| `meta` | `1` | Show employment and location. |
| `excerpt` | `1` | Show the excerpt. |

### Structured data

The page of an open job carries a `JobPosting` with title, description, date posted, validity, employment, hiring organisation, job location and, if given, the salary. A job needs a name of the organisation and a town; until both are set under Jobs → Settings, nothing is emitted and the backend says so.

Pages that only list jobs carry no `JobPosting`: Google expects it on the page of the single job.

## Settings

Under **Jobs → Settings**:

| Setting | Meaning |
| --- | --- |
| Name, website, logo | The hiring organisation. Empty fields use the site title, the home address and the site logo. |
| Address | Where the jobs are. |
| Apply via | Default for the "Apply now" button. Without a link there is no button. |
| Direct application | Tells search engines that applicants can apply on this website itself. |
| Currency of salaries | Three letters, default `EUR`. |
| Address of the job pages | First part of the address of a job, default `jobs`. |
| Page with the job list | A job past its date links to this page. |
| Job page | Show employment, location, salary and the button around the description. |
| Search engines | Switches the structured data on or off. |
| Uninstall | Delete all jobs and settings when the plugin is deleted. |

## For themes

```php
if ( function_exists( 'rmd_jp_has_open_jobs' ) && rmd_jp_has_open_jobs() ) {
	foreach ( rmd_jp_open_jobs() as $job ) {
		// $job is a WP_Post.
	}
}
```

| Filter | Purpose |
| --- | --- |
| `rmd_jp_open_jobs` | The jobs that count as open. |
| `rmd_jp_jsonld` | The `JobPosting` node of a job; an empty array suppresses it. |
| `rmd_jp_facts` | The facts shown above the description of a job. |

## Styling

The markup is plain; type, colours and links come from the theme. These custom properties adjust the rest:

| Property | Default | Applies to |
| --- | --- | --- |
| `--rmd-jp-gap` | `1.5rem` | Space between the jobs of a list. |
| `--rmd-jp-border` | `1px solid`, 20 % of the text colour | Lines between jobs and around the facts. |
| `--rmd-jp-meta-color` | `inherit` | Employment and location below a title, labels of the facts. |
| `--rmd-jp-meta-size` | `0.9em` | Font size of those. |
| `--rmd-jp-notice-bg` | 10 % of the text colour | Background of the "position filled" notice. |

Classes: `.rmd-jp-list` (`__item`, `__title`, `__meta`, `__excerpt`, `__more`), `.rmd-jp-facts` (`__row--employment`, `--location`, `--salary`), `.rmd-jp-apply` (`__button`), `.rmd-jp-closed`.

## Privacy

The plugin stores no personal data and contacts no external service except GitHub for update checks.

## Installation

Download `rmd-job-postings.zip` from the [latest release](https://github.com/reicheltmediadesign/wordpress-rmd-job-postings/releases/latest), upload it under Plugins → Add New → Upload and activate it. Updates then arrive through the normal WordPress update screen.

Requires WordPress 6.8 and PHP 8.1.

## License

GPL-2.0-or-later. © Philipp Reichelt, [reichelt media.design](https://reicheltmedia.design)
