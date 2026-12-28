# Changelog

All notable changes to this plugin are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

## [0.1.0] – 2026-12-28

### Added

- Post type **Jobs** (`rmd_jp_job`) with its own pages: employment, validity, salary, location and application link per job. Publishing opens a job, a draft closes it.
- **Valid through** with optional automatic extension: the date moves on by whole months as soon as it is less than a week away. Computed on every request, without cron.
- Block **Job list** (`rmd/job-list`) and shortcode `[rmd_jobs]`: the open jobs with a link to each page.
- Blocks **Open jobs** (`rmd/jobs-open`) and **No open jobs** (`rmd/jobs-none`), shortcodes `[rmd_jobs_open]` and `[rmd_jobs_none]`: content that only shows while at least one job is open, or while none is.
- **Structured data**: schema.org `JobPosting` on the page of every open job (filter `rmd_jp_jsonld`); closed and expired jobs emit nothing.
- Job page: facts above and "Apply now" button below the description (filter `rmd_jp_facts`), notice on jobs past their date.
- Settings under Jobs → Settings: hiring organisation, address, application link, currency, address of the job pages, page with the job list.
- Theme functions `rmd_jp_open_jobs()` and `rmd_jp_has_open_jobs()`, filter `rmd_jp_open_jobs`.
- Styling through `--rmd-jp-*` custom properties with neutral fallbacks.
- German translation (formal).
