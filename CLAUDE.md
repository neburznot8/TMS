# CLAUDE.md — Permanent Instructions for TMS

This file contains standing instructions for any Claude session working in this repository. Follow these before doing anything else.

## Startup — read in this order

1. `PROJECT_SUMMARY.md` — project purpose, modules, folder structure, DB files, roles, workflows
2. `BUSINESS_WORKFLOW.md` — diagrams and worked examples for agent/operator/movement/invoice workflows
3. `SESSION_STATE.md` — current status, pending tasks, known issues, security concerns, future enhancements, last analysis date

These three files are the source of truth for project context. Do not re-derive this context from scratch each session.

## Scanning policy

- Do **not** re-scan the entire project (full directory walks, reading every module) unless explicitly requested by the user.
- Minimize token usage: read only the specific files needed for the task at hand, not the whole codebase.
- If `PROJECT_SUMMARY.md` / `BUSINESS_WORKFLOW.md` / `SESSION_STATE.md` already answer the question, use them instead of re-reading source files.

## Before making any change

- Always explain the plan first and get explicit approval before making changes — do not jump straight to edits.
- Never modify application code without approval.
- Never delete files without approval.
- Never modify the database schema without approval.

## Constraints to preserve

- Keep compatibility with **Laragon** (local dev environment) and **PHP 8.x**.
- Preserve the current business workflows documented in `BUSINESS_WORKFLOW.md` (agent → unit/operator → movement → invoice, the `facturado` eligibility gate, the three invoice billing modes, soft-delete/restore behavior) — do not change their behavior incidentally while making unrelated changes.

## Updating state

When a session produces findings, decisions, or changes worth persisting, update `SESSION_STATE.md` accordingly so the next session can continue from there.
