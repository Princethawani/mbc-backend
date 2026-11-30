# MBC App CMS: Portal Test Plan

A step-by-step checklist for testing the web portal (the MBC App CMS). Work through it in order, tick each test, and report anything that doesn't match the **Expected** column.

- **Time needed:** about 2–3 hours for everything; section 1 alone takes about 20 minutes.
- **Who can run it:** anyone. Section 8 has an optional technical check for developers.

---

## Before you start

### Where to test

| Environment | Address | Use it for |
|---|---|---|
| **Dev server** | http://159.89.165.204/mbc-dev-backend/ | **All testing.** |
| Production | https://portal.mbc.mw | **Don't test here.** Real people get emails and content reaches the live app. |

### Rules while testing
1. Start every title with **`[TEST]`** (e.g. `[TEST] Budget explained`) so test content is easy to find and delete.
2. Use **your own email inboxes** for test accounts. Gmail lets you make several from one inbox: `yourname+news@gmail.com`, `yourname+editor@gmail.com`, and so on all arrive in `yourname@gmail.com`.
3. Use a normal browser window for one account and a **private/incognito window** for a second, so you can be signed in as two people at once (e.g. staff and approver).
4. Keep small test files ready: a **JPG/PNG image** (under 2 MB), a short **MP4 video** (under 50 MB) and a short **MP3** audio file.
5. Delete your `[TEST]` content at the end (section 11).

### Test accounts to create

Ask a Super Admin to create these on **User Management → Staff Accounts**, leaving the password empty so each account gets a welcome email. Creating them is itself part of the test (section 3).

| Name to use | Role | Used to test |
|---|---|---|
| Test ICT | Super Admin | Everything, Activity Log, Staff Accounts |
| Test Newsroom | Newsroom | Submitting news |
| Test News Editor | News Editor | Approving news |
| Test Production | Production | Submitting TV programs |
| Test Programmes Approver | Programmes Approver | Approving programs |
| Test Commercial | Commercial Department | Submitting adverts |
| Test Commercial Approver | Commercial Approver | Approving adverts |
| Test App User | *(no portal role; a normal app user)* | Checking that app users can't do staff things |

---

## How to record results

Each test has an ID (e.g. **A3**). Mark it:

- ✅ **Pass**: worked as expected
- ❌ **Fail**: didn't; write a bug report (template at the end)
- ⚠️ **Note**: worked, but something looked odd

---

## 1. Signing in (`/login`)

| ID | Steps | Expected | Result |
|---|---|---|---|
| A1 | Open the portal address. | Sign-in page with the red MBC panel on the left (on a computer) and a white form on the right. The browser tab shows the MBC icon and "Sign in · MBC". | ☐ |
| A2 | Make the window narrow (or use a phone). | The red panel disappears; the form shows the red-and-black MBC logo above it. Nothing is cut off. | ☐ |
| A3 | Click **Sign in** with both fields empty. | The browser asks you to fill in the fields; nothing is sent. | ☐ |
| A4 | Enter a staff email with a **wrong password** and sign in. | Red message "These credentials do not match our records." The email stays filled in. | ☐ |
| A5 | Type in the password field with **Caps Lock on**. | "Caps Lock is on" warning appears under the field. | ☐ |
| A6 | Click the eye icon in the password field. | The password becomes visible; clicking again hides it. | ☐ |
| A7 | Sign in correctly. | The button shows "Signing in…", then the Dashboard opens. | ☐ |
| A8 | Try a wrong password **6 times within a minute**. | After 5 attempts you're told to wait about a minute before trying again. | ☐ |
| A9 | Top-right avatar → **Log out**. | Back to the sign-in page. | ☐ |
| A10 | Click **Forgot password?**, enter your test email, send. | Message that the reset link was emailed. Email arrives within a few minutes (check spam). | ☐ |
| A11 | Open the reset link from A10, set a new password (8+ characters), sign in with it. | Password changes and you can sign in with the new one. | ☐ |
| A12 | Sign in as **Test App User** (correct password). | Refused: "This account doesn't have access to the portal." You stay on the sign-in page. | ☐ |

## 2. Layout and navigation

| ID | Steps | Expected | Result |
|---|---|---|---|
| B1 | Signed in as **Test ICT**, look at the side menu. | Sections **Overview, Commercial, Content, Administration**. Administration has Reports, Push Messages, Activity Log and User Management. | ☐ |
| B2 | Click through each menu item. | Each page opens without an error. The current page is highlighted white in the menu. | ☐ |
| B3 | Open a news article's **Edit** page. | **News** stays highlighted in the menu. | ☐ |
| B4 | Look at the top bar on any page. | Shows the page name (e.g. "Payments"), today's date, a live-feed icon, and your initials, name and role. | ☐ |
| B5 | Sign in as each test account and look at the menu. | Each role sees only its pages: **Newsroom** → News, Categories; **News Editor** → those plus Approvals; **Production** → TV Programs; **Commercial** → Subscriptions, Payments, Video/Radio Adverts. Only **Super Admin** sees Administration. | ☐ |
| B6 | On a phone-width window, tap the ☰ icon. | The menu slides in; the ✕ closes it. | ☐ |
| B7 | Look at the side-menu logo. | "mbc" in red, "inspiring the nation" in black, on a white card. | ☐ |

## 3. Staff accounts and welcome emails (as Test ICT)

| ID | Steps | Expected | Result |
|---|---|---|---|
| C1 | **User Management → Staff Accounts**. | Staff list on the left (only staff, not app users) and a "Add a staff member" form. | ☐ |
| C2 | Create an account with a test email, a role, and **no password**. | Green message saying a welcome email was sent. The person appears in the staff list. | ☐ |
| C3 | Open that inbox. | Email "Your MBC App CMS account" explaining the role, with a **Set your password** button. It says the link expires in 24 hours. | ☐ |
| C4 | Click **Set your password**, choose one, sign in. | Works. Using the same link a second time is refused. | ☐ |
| C5 | Try to create an account with an email that **already exists**. | Error says the email is in use and suggests "Grant access to an existing account". | ☐ |
| C6 | Use **Grant access to an existing account** with **Test App User**'s email and a role. | Green message. The person gets "You now have access to the MBC App CMS", saying they can use their app password. | ☐ |
| C7 | Create an account with a password typed in, but the two fields **different**. | Error under the password field; no account is created. | ☐ |
| C8 | **User Management → App Users**. | List of app users, 25 per page, with search (name/email/phone) and a status filter. | ☐ |

## 4. News and approvals

You need two windows: **Test Newsroom** (staff) and **Test News Editor** (approver).

| ID | Steps | Expected | Result |
|---|---|---|---|
| D1 | As **Newsroom**, **News → Upload news**: title `[TEST] Approval check`, text, author, one image. Save. | Message: "Submitted for approval…". | ☐ |
| D2 | Open the **News** list. | The article shows a yellow **Pending approval** badge. | ☐ |
| D3 | Check the **News Editor**'s inbox. | Email "Approval needed: [TEST] Approval check" with a **Review in the portal** button. | ☐ |
| D4 | In the **MBC Plus app** (test build pointing at the dev server), open News. | The article is **not** shown yet. | ☐ |
| D5 | As **News Editor**, open **Approvals** (menu shows a count). | The article is listed: "New", submitter name, image preview, **Approve** and **Send back** buttons. Only the **News** tab is shown. | ☐ |
| D6 | Click **Approve**. | Green message. The item moves to the "Approved" tab. The menu count goes down (may take up to a minute). | ☐ |
| D7 | Check the **Newsroom** inbox, then the app. | "Approved: …" email arrived. The article now **shows in the app**. | ☐ |
| D8 | As **Newsroom**, edit the article's title and save. | Message about changes sent for review. The list badge says **Changes pending**. | ☐ |
| D9 | Check the app. | The article **is still visible** in the app. | ☐ |
| D10 | As **News Editor**, open Approvals. | Item marked "Changes", with a table showing the old title (crossed out) and the new one. | ☐ |
| D11 | Click **Send back** without typing a reason. | Not allowed: a reason is required. | ☐ |
| D12 | Send back with a reason (e.g. "Fix the headline"). | The submitter gets "Changes requested: …" with the reason. The list shows a red **Rejected** badge with the reason. The article **disappears from the app**. | ☐ |
| D13 | As **Newsroom**, edit again and save. | Goes back to **Pending approval** (still hidden in the app until approved). | ☐ |
| D14 | As **News Editor**, create a news article yourself. | Published straight away, with no approval needed. | ☐ |
| D15 | As **Newsroom**, try to open `/approvals` by typing it in the address bar. | "403 Forbidden". | ☐ |
| D16 | As **News Editor**, open Approvals. | No Programmes or Commercial items are visible. | ☐ |
| D17 | Delete a `[TEST]` article (trash icon → confirm). | It disappears from the list. | ☐ |

## 5. TV programs and approvals

Use **Test Production** (staff) and **Test Programmes Approver**.

| ID | Steps | Expected | Result |
|---|---|---|---|
| E1 | As **Production**, **TV Programs → Upload program**: `[TEST] Program`, category, thumbnail and MP4 video. | Saved with a **Pending approval** badge. The approver is emailed. | ☐ |
| E2 | Click the thumbnail or **Watch**. | The video plays in a pop-up. Closing the pop-up **stops** the sound. | ☐ |
| E3 | Right-click the thumbnail → *Copy image address*. | Address starts with `https://d2gifma0biit9o.cloudfront.net/` if the server stores media on S3, otherwise with the server address. Note which. | ☐ |
| E4 | As **Programmes Approver**, approve it in **Approvals**. | It appears in the app under its category. | ☐ |
| E5 | As **Production**, edit it and **replace the video** with another file. | Saved; Changes pending. After approval, the app plays the **new** video. | ☐ |
| E6 | Use the **category filter** and **search** on the TV Programs page. | The list filters correctly; page 2 keeps the filter. | ☐ |

## 6. Adverts and approvals

Use **Test Commercial** (staff) and **Test Commercial Approver**.

| ID | Steps | Expected | Result |
|---|---|---|---|
| F1 | **Video Adverts → Upload advert**: `[TEST] Video ad`, start date today, end date next week, MP4. | Pending approval. Approver emailed. | ☐ |
| F2 | Look at the card. | Shows the run dates, a **Live** badge (inside the dates) and "N days left". | ☐ |
| F3 | Use the tabs **All / Live now / Scheduled / Ended**. | Counts and lists match the dates. | ☐ |
| F4 | **Radio Adverts → Upload**: `[TEST] Radio ad` with an MP3. | Pending approval; the card has an audio player. | ☐ |
| F5 | Edit the radio advert and **replace the audio** with another MP3. | Saves and plays the new audio. *(This used to fail.)* | ☐ |
| F6 | Edit any advert and change **only the title** (no new file). | Saves without asking for the file again. | ☐ |
| F7 | As **Commercial Approver**, approve both. | Both show in the app during their run dates. | ☐ |

## 7. Activity Log (as Test ICT)

| ID | Steps | Expected | Result |
|---|---|---|---|
| G1 | **Administration → Activity Log**. | A list of what everyone did in sections 1–6, newest first. | ☐ |
| G2 | Find your wrong-password attempt from A4. | "Failed sign-in (wrong password)" with the email tried. **No password is shown anywhere.** | ☐ |
| G3 | Expand (˅) the "Edited news article" entry from D8. | Before → after table for the title, plus IP address and browser. | ☐ |
| G4 | Find the Send back from D12. | Shows who sent it back and the reason. | ☐ |
| G5 | Filter by **Person**, **Section**, **Action** and **date**; try **Search**. | The list narrows correctly; **Clear** (✕) resets it. | ☐ |
| G6 | As any non–Super Admin, type `/activity-log` in the address bar. | "403 Forbidden". | ☐ |

## 8. App visibility check (optional, for developers)

Checks directly that the app's API only returns approved content. Replace the values in `<…>`.

```bash
BASE=http://159.89.165.204/mbc-dev-backend/api
# 1. Sign in as any app user and copy "access_token" from the response
curl -s -X POST "$BASE/login" -H "Accept: application/json" \
     -d "username=<app user email>" -d "password=<password>"
TOKEN=<access_token>

# 2. Lists the app sees
curl -s "$BASE/news"          -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" | grep -o '"title":"[^"]*"'
curl -s "$BASE/promo-adverts" -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
curl -s "$BASE/radio-adverts" -H "Authorization: Bearer $TOKEN" -H "Accept: application/json"
```

| ID | Check | Expected | Result |
|---|---|---|---|
| H1 | A `[TEST]` news article while **pending** or **rejected**. | Not in `/news`. | ☐ |
| H2 | The same article after approval / with changes pending. | In `/news`. | ☐ |
| H3 | `/radio-adverts`. | Returns a list (not an error), each item with `audioUrl`. *(It used to error.)* | ☐ |

## 9. Other pages (quick checks, as Test ICT)

| ID | Page | Check | Result |
|---|---|---|---|
| J1 | Dashboard | Loads; numbers and charts show. *(It is slow, up to ~30 s, on the dev server: known.)* | ☐ |
| J2 | Payments | Summary cards; **status** and **method** filters work; amounts in MWK. | ☐ |
| J3 | Subscriptions | Active / Expiring / Expired badges match the end dates; filter buttons work. | ☐ |
| J4 | Comments | Search filters the list; **View** opens a pop-up with the comments. | ☐ |
| J5 | Categories | Cards show program and subcategory counts; search works across pages. | ☐ |
| J6 | Reports | Pick **Last 7 days** on a report and generate: a PDF opens in a new tab. A range over 31 days or a start after the end shows a message instead. | ☐ |
| J7 | Push Messages | List with channel badges; channel filter works; Delete asks for confirmation. | ☐ |
| J8 | Live Feed Monitor | Page loads. | ☐ |

## 10. Security checks

| ID | Steps | Expected | Result |
|---|---|---|---|
| K1 | As **Test Newsroom**, type `/sales` (the Payments page), `/programs`, `/user/index` and `/reports` in the address bar. | "403 Forbidden" for each: pages outside your role are blocked, not just hidden. | ☐ |
| K2 | Signed out, open `/register`. | "404 Not Found": public sign-up is switched off. | ☐ |
| K3 | As **Test App User** (no portal role), try `/approvals` and `/activity-log`. | "403 Forbidden" on both. | ☐ |
| K4 | Sign out, then press the browser's **Back** button. | You can't use the portal without signing in again. | ☐ |
| K5 | Signed in as staff, paste a delete address into the address bar, e.g. `/news/1/delete`. | "405 Method Not Allowed": nothing is deleted (deleting only works through the Delete button). | ☐ |

## 11. Clean-up

- [ ] Delete all `[TEST]` news, programs and adverts.
- [ ] Ask a Super Admin to remove the test accounts' roles (or deactivate them) if they're no longer needed.

---

## Bug report template

Copy this for each ❌ (one bug per report):

```
Test ID:        (e.g. D6)
Account/role:   (e.g. Test News Editor)
Browser/device: (e.g. Chrome on Windows / Safari on iPhone)
Page address:   (copy from the address bar)

What I did:
1.
2.

What I expected:

What happened instead:

Screenshot / screen recording: (attach)
Time it happened: (helps find it in the Activity Log and server logs)
```

## Sign-off

| Section | Tester | Date | Result (Pass / Fail / Notes) |
|---|---|---|---|
| 1. Signing in | | | |
| 2. Layout and navigation | | | |
| 3. Staff accounts | | | |
| 4. News and approvals | | | |
| 5. TV programs | | | |
| 6. Adverts | | | |
| 7. Activity Log | | | |
| 8. App visibility (optional) | | | |
| 9. Other pages | | | |
| 10. Security checks | | | |
