# Changelog

All notable changes recorded here follow [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Fixed

- Dogfood uses the reviewed organization allowlist at
  `0d0ec2daa121874801cf78c8c5d1408a9f2e1260`, with all three source hashes
  verified, matching the main CI workflow.
- Changelog summaries stop at the first sentence after a URL. URL path and
  query suffixes are no longer mistaken for initials or abbreviations. Only
  known abbreviation words use case-insensitive matching, so PCRE 10.45+'s
  Unicode case-folding change does not turn a lowercase URL suffix into an
  uppercase initial. Actual Unicode initials and case-insensitive abbreviations
  remain supported; the original expected summary stays unchanged.
