# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.3.3] - 2026-12-15

### Fixed
- Reed-Solomon error correction codewords: the data polynomial is now multiplied by x^n before
  being divided by the generator polynomial (ISO/IEC 18004:2015 §7.5.2), and the remainder always
  yields n codewords, even when its leading coefficients are zero.
