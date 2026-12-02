# BasaLumina: Reading Level Assessment

**Developer:** Alren John Apat (BSIT-3A) · **Users:** Reading teacher, School head  
**Final pull request deadline:** Friday, December 4

---

## Problem statement

Elementary schools in Sta. Lumina assess pupils' reading levels at the start and end of the year on paper forms.
Comparing results to see who improved takes weeks, and struggling readers are identified late.

## General objective

To develop a system that records reading assessments and shows each pupil's progress.

## Core modules (deliver all of them)

- Login for each role (Reading teacher, School head), with pages and API checks per role
- Pupils: full CRUD
- Assessments (pre-test or post-test): full CRUD
- Reading levels (frustration, instructional, independent): full CRUD
- Key feature: pre-test vs post-test level per pupil, and a list of pupils still at frustration level after the post-test
- Search or filter on the main list, with pagination once records pass 20

**Main CRUD resources (minimum):** Pupils, Assessments, Reading levels  
**Key feature beyond CRUD:** Pre-test vs post-test level per pupil, and a list of pupils still at frustration level after the post-test

## Who can do what

Reading teachers record assessments only for pupils in their own sections. The school head views all sections'
summaries but cannot edit results.

---

## Requirements for every IT304 system

| Area | Requirement |
| --- | --- |
| Stack | React (Vite) frontend + PHP API in `api/` + MySQL in `database.sql`, on the IT304 template |
| Login and roles | Login with hashed passwords; every PHP endpoint checks the user's role on the server |
| CRUD | Full create, read, update, delete on at least 3 resources |
| Key feature | The feature above works and is enforced in PHP, not only in React |
| Security | Prepared statements only (`?` placeholders), no passwords in the code |
| Data | `database.sql` creates all tables and sample data, and can be imported twice. Your live site is public: sample data only |
| Design | Works on a phone and a laptop |
| Workflow | Work on `dev`; every release goes through a pull request to `main` |

## How to build it: **P**roblems **R**equire **D**ata, **A**PIs, **F**rontends, **T**ests

| Step | Do this | By |
| --- | --- | --- |
| 1. Problem | List the pain points above and what your system must guarantee | Nov 11 |
| 2. Requirements | Write your roles, resources and rules (who can do what) in your README | Nov 11 |
| 3. Database | `database.sql`: one table per resource, foreign keys, sample data | Nov 18 |
| 4. API | `api/*.php`: login, roles, CRUD, the key feature | Nov 25 |
| 5. Frontend | React pages, one per task, phone-friendly | Nov 25 |
| 6. Test and deploy | Try to break each rule, build, push to `dev`, open a pull request | Dec 4 |

## How you'll be graded (100 points)

Graded on your **live site**, released from `main`, against this file. Full rubric: ask your instructor for the IT304 Final Project Rubric.

| Criterion | Points |
| --- | --- |
| Core modules: every module above works | 25 |
| Key feature: works and is enforced in PHP | 20 |
| Login and roles: hashed passwords, roles checked in PHP | 15 |
| Database: `database.sql` with tables, foreign keys, sample data | 10 |
| Security: prepared statements, no secrets in the code | 10 |
| Design: usable on a phone and a laptop | 10 |
| Workflow: steady commits, pull request by Dec 4 | 10 |

AI tools are allowed, but you must be able to explain any part of your code during the demo.
