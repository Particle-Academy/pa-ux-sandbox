# Changelog

All notable changes recorded here follow [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Fixed

- Changelog summaries stop at the first sentence after a URL. URL path and
  query suffixes are no longer mistaken for initials or abbreviations. Only
  known abbreviation words use case-insensitive matching, so PCRE 10.45+'s
  Unicode case-folding change does not turn a lowercase URL suffix into an
  uppercase initial. Actual Unicode initials and case-insensitive abbreviations
  remain supported; the original expected summary stays unchanged.
