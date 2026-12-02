# BasaLumina: Reading Level Assessment

**Developer:** Alren John Apat (BSIT-3A)

## The problem in my own words
Elementary reading teachers in Sta. Lumina record reading assessments on paper, which makes it slow to compare a pupil's beginning- and end-of-year results. It is also easy to overlook pupils who still need intensive reading support. BasaLumina keeps pupils, reading levels, and assessments in one place so teachers can track progress and the school head can review results across sections.

## Roles
| Role | What they can do |
| --- | --- |
| Reading teacher | View pupils in their assigned section; create, view, update, and delete those pupils' assessments; manage pupils and reading levels; view progress for their section. |
| School head | View pupils, assessments, reading levels, progress, and frustration-level summaries across all sections. Cannot create, update, or delete pupils or assessment results. |

## Resources (my database tables)
| Resource | Fields |
| --- | --- |
| Users | id, full_name, username, password_hash, role, section_id, created_at |
| Sections | id, section_name, grade_level, created_at |
| Pupils | id, section_id, first_name, last_name, gender, birth_date, created_at, updated_at |
| Reading levels | id, level_name, rank_order, description, created_at |
| Assessments | id, pupil_id, reading_level_id, teacher_id, assessment_type, assessment_date, remarks, created_at, updated_at |

## Key feature
BasaLumina compares each pupil's pre-test and post-test level using the reading-level order, and lists pupils whose latest post-test is still at frustration level. PHP enforces roles, teacher section assignments, valid foreign keys, and the one-pre-test/one-post-test rule so users cannot bypass the rules by sending requests directly to the API instead of using React.

## Rules (who can do what)
1. Only authenticated users can access protected API resources.
2. A reading teacher can view and manage pupils only in the section assigned to that teacher.
3. A reading teacher can create, update, or delete assessments only for pupils in the teacher's assigned section.
4. A school head can view records across all sections but cannot create, update, or delete pupils or assessment results.
5. Every pupil must belong to an existing section.
6. Every assessment must reference an existing pupil, reading level, and reading teacher.
7. An assessment type must be either `pre_test` or `post_test`.
8. Each pupil may have at most one `pre_test` and one `post_test`; duplicate attempts are rejected with HTTP 409.
9. Reading levels have a unique name and rank order; frustration is the lowest level, followed by instructional, then independent.
10. Progress compares the pupil's pre-test and post-test rank: improved, unchanged, or declined; missing either test is reported as incomplete.
11. The frustration list includes pupils whose latest post-test level is `frustration`.
12. Input validation and all permission/rule checks happen in PHP using prepared SQL statements, not only in the React interface.

## Demo accounts for staging review

These sample users are inserted by `database.sql` and authenticate through the existing PHP login API. The login page's **Staging / Demo Access** cards fill these credentials into the form; they do not bypass authentication.

| Role | Username | Demo password | Access |
| --- | --- | --- | --- |
| Reading teacher | `teacher1` | `teacher123` | Grade 1 - Sampaguita |
| Reading teacher | `teacher2` | `teacher123` | Grade 1 - Rosal |
| School head | `head` | `head123` | Read-only access across sections |

Use sample credentials only for classroom/staging review. Never use personal passwords or publish real credentials.

## Local setup
1. Start Apache and MySQL in XAMPP.
2. Create a personal database named `basalumina_db` in phpMyAdmin and import `database.sql`.
3. Copy `api/config.local.example.php` to `api/config.local.php`. Set `db_name` to `basalumina_db` and your local MySQL credentials.
4. Open `http://localhost/it304-3a-apat-alren-john-dev/api/health.php` to check the API/database connection.
5. Login using one of the demo accounts listed above. API login uses a PHP session cookie.

The SQL file is safe to import repeatedly because it drops and recreates only this project's tables. Use your own database; never import this file into a shared classmate database.

## Frontend development and staging build

Run commands from the `frontend/` directory:

```bash
npm install
npm run dev
```

Use the Vite development server while coding. Before pushing changes to `dev`, create the deployable frontend build:

```bash
npm run build
```

Vite writes the production files to `frontend/dist/`. Commit the updated `frontend/dist/` together with your source changes because the staging server serves the built files, not `frontend/src/`. Then commit and push your branch:

```bash
git add .
git commit -m "Update BasaLumina frontend"
git push origin dev
```

After pushing, verify the staging site and test all three demo accounts above. The build must be regenerated after every change under `frontend/src/`.

## API endpoints and Postman checks

Base URL for XAMPP: `http://localhost/it304-3a-apat-alren-john-dev/api`

| Method | Endpoint | Purpose |
| --- | --- | --- |
| POST | `login.php` | Login with JSON `{"username":"teacher1","password":"teacher123"}` |
| GET | `me.php` | Return the logged-in user |
| POST | `logout.php` | End the session |
| GET | `sections.php` | List allowed sections |
| GET/POST/PUT/DELETE | `pupils.php` | Pupils CRUD; use `?id=1` for one pupil |
| GET/POST/PUT/DELETE | `reading_levels.php` | Reading-level CRUD; use `?id=1` for one level |
| GET/POST/PUT/DELETE | `assessments.php` | Assessment CRUD; supports `?id=1` and `?pupil_id=1` |
| GET | `progress.php` | Compare pre-test and post-test levels |
| GET | `progress.php?still_at_frustration=1` | Pupils still at frustration after post-test |
| GET | `health.php` | Check PHP and database connection |

Send JSON bodies for POST/PUT with `Content-Type: application/json`. Keep Postman's cookie jar enabled after login so the PHP session cookie is sent to later requests.

### Suggested rule tests
1. **Pass:** login as `teacher1` / `teacher123`, then `GET pupils.php`; only section 1 pupils should appear.
2. **Fail (401):** clear Postman cookies and call `GET pupils.php`; response should be 401.
3. **Fail (403):** login as `teacher1` and try `POST pupils.php` with `{"section_id":2,"first_name":"Test","last_name":"Pupil"}`; response should be 403.
4. **Pass:** create a post-test for pupil 1 using `pupil_id:1`, `reading_level_id:3`, `assessment_type:"post_test"`, and a valid `assessment_date` only if pupil 1 does not already have a post-test. The included sample already has one, so use a new test pupil or reset/import the sample database first.
5. **Fail (409):** create another `pre_test` for pupil 1; the included sample already has one, so it should return 409.
6. **Pass:** login as `head` / `head123`, then call `GET progress.php`; records from both sections should appear.
7. **Fail (403):** while logged in as `head`, try `POST assessments.php`; it should return 403.

Expected response codes: `200` success, `201` created, `400` missing required query ID, `401` not logged in, `403` role/section forbidden, `404` not found, `409` duplicate/conflicting rule, `422` invalid input, and `405` unsupported method.
