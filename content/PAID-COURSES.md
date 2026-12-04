# Paid courses and enrollment

Existing courses default to free. Free courses stay public and do not record progress.

In Studio, open Lessons, select a course, and open Course settings. Choose Paid,
enter the price and three-letter currency (GHS by default), then save. Publish
when ready. You may also edit course.json directly:

```json
"access": "paid",
"price": "150.00",
"currency": "GHS"
```

The student registers an account. After confirming payment outside the site,
open Studio > Enrollments, enter their email, choose the paid course, confirm
payment/access approval, and grant enrollment. Revoke access from the same page.
No payment gateway, checkout, or automated payment verification is included.

Enrolled students get a completion checkbox on each paid lesson and resume links
on their dashboard. Revocation retains progress. Administrators can preview paid
lessons without enrollment, but need enrollment to record personal progress.

Course manifests/content remain in content/courses. Enrollments and progress are
stored in course_enrollments, lesson_progress, and course_resume in the configured database;
tables are created automatically on first use. Back up the database as well as
the content directory. Losing the database loses accounts, enrollments, and
progress, even though course files survive. Lesson URL-name changes reset that
lesson's visible progress; old progress records remain stored.

The PHP lesson page and lesson API enforce access on the server. The web server
document root must be public/ (or use the supplied rewrite/router configuration)
so private content files cannot be downloaded directly. Paid outlines/titles
remain visible; lesson bodies and example code are locked. Course prices are
informational for manual enrollment, not a payment receipt.
