# CitiSense Admin — Test Cases

Manual test cases for every admin-website feature added or changed in November 2026
(see `REDESIGN_NOTES.md`). Each case has **preconditions**, **steps** and the **expected result**.
Write **Pass / Fail** and a note in the last line of each case.

## Before you start

* **Use a test copy of the database, not the live one.** Some cases change report statuses,
  ban residents or add rows. In phpMyAdmin: Export the `citisense` database, then Import it as
  `citisense_test`, and point the admin site at it (`DB_NAME=citisense_test`).
* Log in as the barangay administrator.
* You need at least:
  * 2 residents with **the same first and last name** (different user IDs), plus 10 other residents;
  * reports in every status (Pending, In Progress, Overdue, Resolved, Rejected);
  * 2–3 **Pending** reports of the same type within ~60 m of each other (so they show on Possible Duplicates);
  * 1 Resolved report with resident feedback;
  * 1 announcement with a resident's comment and a reply;
  * a conversation in Messages with a resident.
* Test on: a desktop browser (Chrome or Edge), an **iPhone** (Safari), an **Android phone**, a tablet.
  For screen sizes on a computer, use the browser's developer tools (F12 › device toolbar):
  1440, 1024, 768, 390 and 320 pixels wide.
* "SQL" steps are run in phpMyAdmin (SQL tab) or MySQL Workbench **on the test database**.

### Useful SQL

```sql
-- Report statuses: STAT001 Pending, STAT002 In Progress, STAT003 Resolved, STAT004 Overdue, STAT005 Rejected.

-- Make an In Progress report's expected completion date pass (as if time went by):
UPDATE reports SET timeline = UTC_TIMESTAMP() - INTERVAL 5 MINUTE WHERE reportID = 'REP___';

-- Count reports the way the admin site does (confirmed duplicates left out):
SELECT s.statusName, COUNT(*) AS total
FROM reports r JOIN stats s ON s.statusID = r.statusID
WHERE r.barangayID = 'BRG___'
  AND r.reportID NOT IN (SELECT reportA COLLATE utf8mb4_unicode_ci FROM duplicate_reviews WHERE decision = 'linked')
GROUP BY s.statusName;

-- Confirmed duplicates (reportA = duplicate, reportB = its main report):
SELECT reportA, reportB, decidedAt FROM duplicate_reviews WHERE decision = 'linked';

-- Bans:
SELECT userID, reason, bannedAt, liftedAt FROM user_bans ORDER BY banID DESC;
```

Dates in the database are in **UTC**; the admin site shows **Philippine time (UTC+8)**.

---

## A. Opening a report in place ("View")

### A-01 View from the Reports page keeps the tab
* **Pre:** Reports page, **In Progress** tab, page 2 if there is one, a search or type filter applied.
* **Steps:** Click **View** on a report. Close the panel.
* **Expected:** The details panel opens on the right. The address bar gains `&open=REP…` but the tab,
  filters and page stay the same. After closing, the list is exactly as before (no jump to **All**).
* Result:

### A-02 View from Possible Duplicates
* **Steps:** Possible Duplicates › **View Report** on any report.
* **Expected:** The report's details open on the Possible Duplicates page. You are not sent to Reports.
* Result:

### A-03 View from Resident Feedback
* **Steps:** Reports › Resident Feedback › **View Report**.
* **Expected:** The details of *that feedback's* report open on the Feedback page.
* Result:

### A-04 View from the Issue Map
* **Steps:** Issue Map › **View** beside a place › click **View** on one report in the list.
* **Expected:** The list of the place's reports opens, then the report's details open on the map page.
  Closing the details brings the place list back.
* Result:

### A-05 View from the Dashboard and Messages
* **Steps:** Dashboard › click a report under *Latest reports*. Messages › open a conversation ›
  click a report tag ("Report REP… · Pothole") on a message.
* **Expected:** The details open on the same page each time.
* Result:

### A-06 Refresh keeps the open report
* **Steps:** Open a report's details on any page, press F5 (refresh).
* **Expected:** The page reloads with the same report's details open.
* Result:

### A-07 Actions from another page stay on that page
* **Pre:** A Pending report shown on Possible Duplicates.
* **Steps:** Possible Duplicates › View Report › **Accept** › confirm.
* **Expected:** Success message; you are still on Possible Duplicates and the report shows In Progress.
* Result:

### A-08 Old links still work
* **Steps:** Open `reports.php?open=REP___` (a report that is not on the first page of the New tab).
* **Expected:** The New tab shows, and that report's details open on top (loaded even though it is not in the list).
* Result:

---

## B. Possible Duplicates and confirmed duplicates

### B-01 Marking a duplicate removes it from Possible Duplicates
* **Pre:** A group with a suggested main report and at least one other report.
* **Steps:** **Mark as Duplicate** on a non-main report › keep "Same problem as" = the main report › confirm.
* **Expected:** Success message mentioning the main report. The marked report is **gone** from the page:
  no "Marked as duplicate of…" line and no "Open report" button. If no other suggestions remain, the group disappears.
* SQL check: the pair appears in `duplicate_reviews` with `decision = 'linked'`.
* Result:

### B-02 The main report cannot be marked as a duplicate
* **Steps:** Look at the report labelled **Suggested main report** in a group.
* **Expected:** It has no **Mark as Duplicate** button.
* Result:

### B-03 Not a Duplicate
* **Steps:** **Not a Duplicate** on a report › confirm.
* **Expected:** It is no longer suggested in that group; it stays an ordinary open report on the Reports page.
* Result:

### B-04 Confirmed duplicates are not separate entries on Reports
* **Pre:** B-01 done.
* **Steps:** Reports › **All** tab, then the tab of the duplicate's status.
* **Expected:** The duplicate is **not** listed in any tab and not counted in the tab numbers. Its main
  report shows "**N confirmed duplicate report(s) follow this report · see them in View**".
* Result:

### B-05 Duplicates are listed inside the main report
* **Steps:** View the main report.
* **Expected:** A section **Confirmed duplicate reports (N)** lists each duplicate (photo, ID, type, date,
  resident, status) with a View button. Viewing one shows "**Confirmed duplicate of report …**" and
  **Open main report …**.
* Result:

### B-06 Searching a duplicate's ID finds its main report
* **Steps:** Reports › search for the duplicate's report ID.
* **Expected:** The **main** report is listed.
* Result:

### B-07 Main report labels
* **Steps:** Look at the main report on Reports › All while it is **Pending**, then Accept it.
* **Expected:** Before accepting: **Suggested main report** (outlined tag). After accepting: **Main report**
  (solid blue tag), in the list and in View.
* Result:

### B-08 "Duplicate of" only after confirmation
* **Steps:** On Reports, look at a report that is only *suggested* on Possible Duplicates (not marked).
* **Expected:** It shows "**Possible duplicate of … · not confirmed** · Review", never "Duplicate of report …".
  Two reports at the exact same saved location say "Same place and type of issue as report …", also never "Duplicate of".
* Result:

### B-09 Duplicates follow the main report's status
* **Steps:** Resolve the main report (Mark as Resolved).
* **Expected:** Its confirmed duplicates become Resolved too (check in the main report's View list), and each
  duplicate's resident gets a notification.
* Result:

---

## C. Dates and times (Philippine time)

### C-01 Submission time is correct
* **Steps:** Submit a report from the mobile app. Note your phone's clock. Open it on Reports.
* **Expected:** *Submitted* shows today's date and the time you sent it (Philippine time), and the Dashboard
  shows "Just now" / "N minutes ago". Refresh: the time does not change.
* Result:

### C-02 Relative times
* **Pre:** A report sent about 4 hours ago.
* **Expected:** Dashboard says "4 hours ago"; Reports shows a time 4 hours before now.
* Result:

### C-03 Expected completion date is kept as chosen
* **Steps:** View an In Progress report › choose an expected completion date of tomorrow 5:00 PM › Save Date. Refresh.
* **Expected:** It shows tomorrow 5:00 PM. SQL: `timeline` is tomorrow **09:00:00** (UTC).
* Result:

### C-04 Date filters use Philippine days
* **Steps:** Reports › From date = To date = today › Search.
* **Expected:** Every report sent today (Philippine time) is listed, including ones sent between midnight and 8:00 AM.
* Result:

### C-05 Other places
* **Steps:** Check times on Messages, Announcements (comments), Resident Feedback, Notifications and the
  downloaded summary (Reports › Download Summary › CSV, *Today*).
* **Expected:** All show Philippine time; "Today" contains today's reports.
* Result:

### C-06 Database Check
* **Steps:** Open `admin/db_check.php`.
* **Expected:** "Time zones" row is OK: "Stored in UTC, shown in Asia/Manila", and the newest report's shown
  time is right. If it warns that reports are "in the future", set `CS_DB_TIMEZONE=Asia/Manila`.
* Result:

---

## D. Issue Map

### D-01 Counts match the View list
* **Steps:** Issue Map › for each place in *Places with the most reports*, note "N reports · M open" › View.
* **Expected:** The list shows exactly **N** reports; **Open only** shows exactly **M**.
  Open = Pending, In Progress or Overdue. Confirmed duplicates are not counted separately.
* Result:

### D-02 Hover on every hotspot (mouse)
* **Steps:** Move the mouse over **every** coloured spot on the map, including spots close to other spots and
  spots near the edges of the map. Zoom in and out and repeat.
* **Expected:** Each spot shows a box with the address, the **total number of reports** and the **number per
  category**, fully inside the map (below the spot near the top edge, shifted near the side edges).
  Clicking a spot opens its list of reports.
* Result:

### D-03 Tap on every hotspot (phone / tablet)
* **Steps:** On a phone, tap each spot once, then tap the same spot again; then tap an empty part of the map.
* **Expected:** First tap: the box with the total and per-category numbers and "Tap again to see the reports".
  Second tap: the list of reports. Tapping empty map closes the box.
* Result:

### D-04 Sidebar stays above the map
* **Steps:** On a phone or a narrow window (≤1024 px), open the Issue Map, drag/zoom the map, then tap **Menu**.
  Repeat on the Dashboard (it has a map too).
* **Expected:** The menu covers the map completely, including the map's + / − buttons; every menu item can be tapped.
* Result:

### D-05 Heat is visible
* **Expected:** The coloured heat spots are visible on the Issue Map and on the Dashboard map.
* Result:

---

## E. Admin account (SQL scripts)

### E-01 Change the admin email
* **Steps:** Run `database/update_admin_email_2026_11.sql` (works with MySQL Workbench safe mode).
* **Expected:** The final SELECT shows the admin with `brgyduljo.fatima@gmail.com`. Logging in works with the
  new email and the old password; the old email no longer works. Running it again changes nothing.
* Result:

### E-02 Change the admin name
* **Steps:** Run `database/update_admin_name_2026_11.sql`, log out, log in.
* **Expected:** Sidebar shows **Duljo-Fatima Admin** (initials DA), Dashboard greets "Duljo-Fatima!". A
  *resident* named Christille Dablo (if any) is not changed.
* Result:

### E-03 Forgot password with the new email
* **Steps:** Log in page › Forgot your password? › enter the new email.
* **Expected:** The code arrives (mail settings are on the mobile API service — update them there if the
  sender is still the old address).
* Result:

---

## F. Layout on every screen size

### F-01 Nothing spills out
* **Steps:** At 1440, 1024, 768, 390 and 320 px, open every page: Dashboard, Reports (each tab), Possible
  Duplicates, Feedback, Issue Map, Analytics, Announcements, Messages, Residents, Banned Users, Settings,
  and a report's details panel.
* **Expected:** No sideways scrolling of the page; long emails/addresses wrap inside their boxes; wide tables
  scroll inside their card; buttons stay inside their cards.
* Result:

### F-02 Reports tabs on phones
* **Expected:** At ≤640 px, the six tabs show as a 3 × 2 grid with their numbers, words not cut in the middle.
  On a tablet the strip scrolls sideways with the chosen tab in view.
* Result:

### F-03 Dropdowns look the same on every device
* **Steps:** On an iPhone, an Android phone and a computer, open: Reports › type of issue and Sort by;
  Download Summary › Time period and File type; Analytics filters; Messages › About; Possible Duplicates ›
  Mark as Duplicate › Same problem as.
* **Expected:** The same white list with rounded corners and a check mark on the chosen option everywhere
  (no iPhone wheel picker). The list never goes off-screen (opens upward near the bottom). The choice is used
  (search filters by it, download uses it). Download without choosing a period shows "please choose".
  Keyboard: Tab to it, arrow keys, Enter, Esc work.
* Result:

### F-04 Login page on small screens
* **Steps:** Open the login page on a phone (portrait), a small phone (≈320 px wide) and a tablet.
* **Expected:** Blue header with clouds, skyline, the CitiSense badge and "Making Every Report Count", and a
  white card with the form over it. On a normal phone everything fits without scrolling. Logging in works.
  Same look on Forgot password.
* Result:

### F-05 Dashboard summary cards
* **Steps:** Dashboard at 1440, 1024, 768, 390 and 320 px.
* **Expected:** Desktop: five cards in a row. Tablet: two wide cards then three. Phone: *Total reports*
  across the top, then two by two. Narrow cards: icon, number and label stacked and centred; wide cards:
  icon beside number and label, centred. Nothing overflows.
* Result:

---

## G. Duplicate reports' expected completion date

### G-01 A confirmed duplicate has no date form
* **Pre:** A confirmed duplicate whose main report is In Progress.
* **Steps:** View the duplicate.
* **Expected:** No date input or Save Date button. A section **Expected completion date** shows the main
  report's date and "Inherited from main report REP…", with **Open main report**.
* Result:

### G-02 Changing the main report's date updates the duplicates
* **Steps:** View the main report › set a new expected completion date › Save Date. View the duplicate.
* **Expected:** The duplicate shows the new date. SQL: both have the same `timeline`.
* Result:

### G-03 The server refuses a separate date for a duplicate
* **Steps (technical):** In the browser console on the Reports page:
  `fetch("update_report_timeline.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({reportID:"<duplicate ID>",timeline:"2026-12-31T17:00"})}).then(r=>r.json()).then(console.log)`
* **Expected:** `success: false`, "… is a duplicate of report … Change report … instead."; the date is unchanged.
* Result:

### G-04 Possible (unconfirmed) duplicates keep their own date
* **Pre:** An In Progress report that is only *suggested* on Possible Duplicates.
* **Expected:** Its View still has the date form and Save Date works.
* Result:

---

## H. Automatic Overdue

### H-01 A passed date makes the report Overdue
* **Pre:** An In Progress report with an expected completion date.
* **Steps:** SQL: move its date 5 minutes into the past (see Useful SQL). Open or refresh any admin page.
* **Expected:** The report is now **Overdue**, listed in the Overdue tab; History shows "Automatically marked
  Overdue because the expected completion date passed."; the resident gets a notification.
* Result:

### H-02 Without opening the admin site (scheduled job)
* **Pre:** The scheduled job is set up (`php cron/check_overdue.php` every 5 minutes, see REDESIGN_NOTES.md).
* **Steps:** Log out of the admin site. SQL: move an In Progress report's date into the past. Wait for the next run.
* **Expected:** SQL shows the report as `STAT004`; the mobile app shows it Overdue. The job's log says
  "overdue check: {"BRG…":["REP…"]}".
* Result:

### H-03 Without refreshing the page
* **Steps:** Open Reports › Overdue tab and leave it. SQL: move an In Progress report's date into the past. Wait up to 1 minute.
* **Expected:** The page refreshes by itself and the report appears in the Overdue tab; tab numbers update.
  If a dialog or the details panel is open, a notice "Some reports changed status… Refresh the list" appears instead.
* Result:

### H-04 Accepted without a date is not Overdue
* **Steps:** Accept a Pending report **without** choosing an expected completion date. Open other pages.
* **Expected:** It stays **In Progress**.
* Result:

### H-05 Resolved before the deadline
* **Steps:** Resolve an In Progress report whose date is in the future. SQL: move its date into the past. Refresh.
* **Expected:** It stays **Resolved**.
* Result:

### H-06 Extending the date before it passes
* **Steps:** Report with a date 2 minutes away › set a new date next week › wait 3 minutes › refresh.
* **Expected:** Still **In Progress**.
* Result:

### H-07 Overdue report gets a new date
* **Steps:** View an Overdue report › choose a future date › Save Date.
* **Expected:** It moves back to **In Progress** and leaves the Overdue tab.
* Result:

### H-08 Overdue report is resolved
* **Steps:** Change Status › Resolved on an Overdue report.
* **Expected:** It leaves the Overdue tab and is listed under Resolved; the Overdue count goes down.
* Result:

### H-09 Confirmed duplicates follow the main report
* **Steps:** SQL: move the **main** report's date into the past. Refresh.
* **Expected:** Main report and its confirmed duplicates are all Overdue. Moving only a duplicate's date into
  the past (SQL) does **not** make it Overdue on its own.
* Result:

---

## I. Report counts

### I-01 Summary cards match the database and the Reports page
* **Steps:** Dashboard: note Total, Overdue, Pending, In Progress, Resolved. Reports: note each tab's number.
  Run the counting SQL.
* **Expected:** All three agree. Total = the **All** tab (it includes Rejected; the card says "incl. N rejected").
  Confirmed duplicates are not counted (the note under *Report summary* says how many).
* Result:

### I-02 Counts follow every change
* **Steps:** One at a time: a resident submits a report; accept one; mark one as a duplicate; resolve one;
  reject one. After each, check the Dashboard and the Reports tabs.
* **Expected:** The right card/tab goes up or down by one each time (marking a duplicate lowers the count by one).
* Result:

### I-03 Issue Map and Analytics use the same rule
* **Expected:** Issue Map's "Based on N reports" and Analytics' totals do not include confirmed duplicates.
* Result:

---

## J. New reports needing attention

### J-01 Dashboard box and menu badge agree
* **Expected:** "**N new reports need your attention**" on the Dashboard and the number beside **Reports** in
  the menu are the same, and equal the Reports page's **New** tab. Overdue reports are only mentioned
  separately ("· N overdue"), not counted in N.
* Result:

### J-02 A new report raises both counts by itself
* **Steps:** Leave the Dashboard open. A resident submits a report from the app. Wait up to 1 minute (or switch
  to another browser tab and back).
* **Expected:** Both numbers go up by one without reloading. If they were 0, the "You are all caught up" box
  changes into the attention box and the menu badge appears.
* Result:

### J-03 Reviewing lowers both counts
* **Steps:** Accept, reject or mark as duplicate one new report.
* **Expected:** Both numbers go down by one. Opening (viewing) a report without acting on it does not change them.
* Result:

### J-04 Links go to the right reports
* **Steps:** Click **Review New Reports**, the menu's **Reports**, and the "· N overdue" link.
* **Expected:** The New tab (the reports that make up N); the Overdue tab for the overdue link.
* Result:

---

## K. Banning residents

### K-01 Ban a resident
* **Steps:** Residents › **Ban User** on a resident › read the dialog › type a reason › **Ban User**.
* **Expected:** Message "… was banned and moved to Banned Users…". The resident is gone from **Residents**
  (its number −1), and listed under **Banned Users** (+1) with the date/time, the admin who banned them, and the reason.
* Result:

### K-02 Cancel does nothing
* **Steps:** Ban User › **Cancel**. Unban User › **Cancel**.
* **Expected:** Nothing changes.
* Result:

### K-03 Nothing is deleted
* **Pre:** K-01, for a resident who has reports, messages and comments.
* **Expected:** Their reports are still on Reports, their messages still in Messages, their comments still
  under announcements; their account still exists (SQL `SELECT * FROM users WHERE userID = …`).
* Result:

### K-04 A banned resident cannot send anything (mobile app)
* **Steps:** As the banned resident in the app, try to: submit a report; send a message about a report;
  comment on an announcement; give feedback on a resolved report.
* **Expected:** Each is refused; nothing new appears in the admin site. The app should show the message
  "Your CitiSense account has been banned by the barangay. Please contact your barangay office."
  (if the app shows a general error instead, report it to the app developers).
* SQL alternative: `INSERT INTO reports (...)` with the banned userID fails with that message (error 1644).
* Result:

### K-05 A banned resident cannot log in *(needs the mobile API change)*
* **Steps:** Log in to the app as the banned resident.
* **Expected:** Login refused with the ban message. **Known limitation:** this works only after the mobile
  API adds the check in REDESIGN_NOTES.md ("Banned residents"). Until then, mark this case "Blocked".
* Result:

### K-06 Others are not affected
* **Expected:** A resident with **the same name** as the banned one can still submit reports and messages.
  The barangay can still reply to the banned resident in Messages and comment on announcements.
* Result:

### K-07 Unban
* **Steps:** Residents › **Banned Users** › **Unban User** › confirm.
* **Expected:** Message "The ban on … was lifted…". The resident is back in **Residents**, removed from Banned
  Users, and can submit reports and messages again in the app. SQL: the ban row has `liftedAt` filled in (kept as history).
* Result:

### K-08 Search and pages
* **Steps:** Search by name, email and user ID in both lists; go to page 2.
* **Expected:** Each list only searches its own residents; paging keeps the list you are on.
* Result:

### K-09 Only allowed people can ban
* **Steps (technical):** Log out, then call `admin/user_ban.php` (e.g. from another browser). Logged in, try to
  ban an administrator's user ID through the browser console.
* **Expected:** Refused (not logged in → 401; an administrator → "could not be found"). A resident of another
  barangay cannot be banned.
* Result:

### K-10 Database Check
* **Expected:** `admin/db_check.php` row "Banned residents: database protection" is OK and lists the active
  `cs_ban_guard_*` triggers.
* Result:

---

## L. Opening a resident's record from Announcements and Messages

### L-01 From an announcement comment
* **Steps:** Announcements › open the comments › click a resident's **name**, then (back) their **picture**.
  Repeat on a **reply**.
* **Expected:** The Residents page opens on the page that contains that resident, with their row highlighted.
* Result:

### L-02 Same names
* **Pre:** Comments from two residents with the same name.
* **Expected:** Each name opens its **own** record (check the user ID on the highlighted row).
* Result:

### L-03 From Messages
* **Steps:** Messages › open a conversation › click the resident's name and picture in the header, the name/picture
  on one of their messages, and **Open in Residents** in the Profile panel.
* **Expected:** The correct resident's record opens, highlighted. Clicking a resident in the conversation list
  on the left still opens the conversation (not the Residents page).
* Result:

### L-04 Banned resident
* **Pre:** The resident is banned.
* **Expected:** Messages shows a red **Banned** tag next to their name; their name/picture (and the Profile
  button "Open in Banned Users") open the **Banned Users** list with their row highlighted, where Unban User is available.
* Result:

---

## M. Everything else still works

### M-01 Regression check
* **Steps:** Accept, reject, restore, change status, resolve a report; set a date; Download Summary (PDF, Word,
  CSV); create/edit/delete an announcement with pictures; hide/show and reply to comments; send, reply to and
  delete messages; change the admin picture and password in Settings; forgot password; log out.
* **Expected:** All work as before, with no error messages. Database Check shows no failed rows.
* Result:
