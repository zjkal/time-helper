---
order: 1
prev: /en/usage/china-holiday.md
---

# 🪧 Special Note

::: warning
All time-related methods accept strings or timestamps in many formats. For **m/d/y** and **d-m-y** style dates, flexible parsing (`toTimestamp()` and similar) works as follows:

- **Slash (/)**: when both `m/d/Y` and `d/m/Y` match without field overflow, **American m/d/Y** wins (e.g. `03/04/2026` → 2026-03-04).
- **Slash (/)**: if `m/d/Y` would overflow (e.g. treating `28` as a month), that format is skipped and **d/m/Y** is used (e.g. `28/10/2033` → 2033-10-28).
- **Hyphen (-) or dot (.)**: European **d-m-y / d.m.Y** style formats apply.
- **Out-of-range dates or times** (e.g. `2026-02-31`): they do not roll over and throw `InvalidArgumentException` (since v1.2.0).

Use `parseExact()` / `isValidDate()` when the format must be fixed (forms, validation). For day-to-day input, prefer **YYYY-MM-DD** or an explicit format so ambiguous values such as `02/03/2024` are not parsed against your intent.
:::