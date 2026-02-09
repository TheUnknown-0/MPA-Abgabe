# MPA-Abgabe System - Testing Guide

## Prerequisites
1. Database must have both `berufsmesse.sql` and `migrations-mpa.sql` imported
2. At least one admin user exists
3. Web server (Apache/Nginx) with PHP 7.4+ running
4. MySQL/MariaDB database configured

## Test Scenarios

### 1. Database Migration Test
**Objective**: Verify that the migration creates all necessary tables and adds sample data

**Steps**:
1. Import `berufsmesse.sql` into a fresh database
2. Import `migrations-mpa.sql`
3. Verify tables exist:
   ```sql
   SHOW TABLES;
   -- Should include: subjects, mpa_topics, users (with teacher role)
   ```
4. Check sample subjects:
   ```sql
   SELECT * FROM subjects;
   -- Should show 8 subjects (Mathematik, Deutsch, etc.)
   ```
5. Check settings:
   ```sql
   SELECT * FROM settings WHERE setting_key LIKE '%teacher%' OR setting_key LIKE 'submission%';
   -- Should include: enable_teacher_selection, submission_start, submission_end
   ```

**Expected Result**: All tables created, sample data inserted, no errors

---

### 2. Admin - Subject Management
**Objective**: Test admin can add, edit, and manage subjects

**Login**: Admin user (username: `admin`, password: `test`)

**Steps**:
1. Navigate to "MPA Fächer" in sidebar
2. **Add New Subject**:
   - Fill in subject name (e.g., "Kunst")
   - Fill in short description
   - Fill in full description
   - Click "Fach hinzufügen"
   - Verify success message
   - Verify subject appears in list
3. **Edit Subject**:
   - Click edit button on a subject
   - Change name or description
   - Click "Speichern"
   - Verify changes saved
4. **Deactivate Subject**:
   - Edit a subject
   - Uncheck "Fach ist aktiv"
   - Save
   - Verify it's marked as "Inaktiv"
5. **Delete Subject** (only if no topics):
   - Try to delete a subject with topics (should fail)
   - Delete a newly created subject with no topics (should succeed)

**Expected Result**: All CRUD operations work correctly, validation prevents deletion of subjects with topics

---

### 3. Admin - Teacher Selection Toggle
**Objective**: Test admin can enable/disable teacher selection feature

**Login**: Admin user

**Steps**:
1. Go to "MPA Fächer" page
2. In Settings section, toggle "Lehrkraftauswahl aktivieren"
3. Click "Einstellungen speichern"
4. Verify success message
5. Log out and log in as a student
6. Go to "MPA Themen" page
7. Verify teacher selection field appears/disappears based on setting

**Expected Result**: Toggle controls whether students see teacher selection field

---

### 4. Student - Topic Submission (3 Topics)
**Objective**: Test students can submit up to 3 MPA topics

**Login**: Student user (e.g., username: `max.mueller`, default password if set)

**Steps**:
1. Navigate to "MPA Themen" in sidebar
2. Verify submission status (should show "open" if within time period)
3. **Submit Topic 1**:
   - Select a subject from dropdown
   - (If enabled) Select a teacher
   - Enter topic title
   - Enter topic description
   - Click "Thema einreichen"
   - Verify success message
   - Verify topic appears in "Thema 1" card
4. **Submit Topic 2**:
   - Repeat for second topic with different subject
5. **Submit Topic 3**:
   - Repeat for third topic
6. **Verify 3-Topic Limit**:
   - Check progress bar shows 3/3
   - Verify no more submission forms available

**Expected Result**: Student can submit exactly 3 topics, each with different subjects

---

### 5. Student - Edit/Delete Pending Topic
**Objective**: Test students can modify pending or rejected topics

**Login**: Student user

**Steps**:
1. Go to "MPA Themen"
2. Find a topic with status "Ausstehend"
3. **Edit Topic**:
   - Click "Bearbeiten" button
   - Modify title or description
   - Click "Speichern"
   - Verify changes saved
4. **Delete Topic**:
   - Click "Löschen" button
   - Confirm deletion
   - Verify topic removed
   - Verify can submit new topic in its place

**Expected Result**: Pending topics can be edited/deleted, approved topics cannot

---

### 6. Teacher - View Assigned Topics
**Objective**: Test teachers can see topics assigned to them

**Setup**: 
1. First enable teacher selection as admin
2. Submit topic as student with teacher selected
3. Create teacher user if needed: username: `teacher.demo`, password: same as other users

**Login**: Teacher user

**Steps**:
1. Navigate to "MPA Themen prüfen" in sidebar
2. Verify dashboard shows statistics:
   - Total topics assigned
   - Pending count
   - Approved count
   - Rejected count
3. Click on "Ausstehend" tab
4. Verify assigned topics are shown with:
   - Student name
   - Topic title
   - Subject
   - Description

**Expected Result**: Teacher sees only topics assigned to them with correct information

---

### 7. Teacher - Approve Topic
**Objective**: Test teachers can approve topics

**Login**: Teacher user

**Steps**:
1. Go to "MPA Themen prüfen"
2. In "Ausstehend" tab, find a topic
3. Click "Genehmigen" button
4. Confirm approval
5. Verify success message
6. Verify topic moves to "Genehmigt" tab
7. Log in as the student
8. Go to "MPA Themen"
9. Verify topic status shows "Genehmigt" with green badge
10. Verify "Bearbeiten" and "Löschen" buttons are disabled for approved topic

**Expected Result**: Topic approved, student cannot modify approved topic

---

### 8. Teacher - Reject Topic
**Objective**: Test teachers can reject topics with feedback

**Login**: Teacher user

**Steps**:
1. Go to "MPA Themen prüfen"
2. In "Ausstehend" tab, find a topic
3. Click "Ablehnen" button
4. Enter rejection reason: "Das Thema ist zu breit gefasst. Bitte konkretisieren Sie..."
5. Click "Ablehnen" in modal
6. Verify success message
7. Verify topic moves to "Abgelehnt" tab
8. Log in as the student
9. Go to "MPA Themen"
10. Verify topic status shows "Abgelehnt" with red badge
11. Verify rejection reason is displayed
12. Verify student can edit the rejected topic

**Expected Result**: Topic rejected with reason, student can see feedback and edit

---

### 9. Student - Resubmit Rejected Topic
**Objective**: Test students can modify and resubmit rejected topics

**Login**: Student user

**Steps**:
1. Go to "MPA Themen"
2. Find rejected topic
3. Click "Bearbeiten"
4. Modify based on rejection feedback
5. Click "Speichern"
6. Verify status changes back to "Ausstehend"
7. Log in as teacher
8. Verify topic appears again in pending

**Expected Result**: Modified topic resets to pending status for re-review

---

### 10. Time-Based Submission Control
**Objective**: Test submission window controls when students can submit

**Login**: Admin user

**Steps**:
1. Go to "Einstellungen" (admin settings page)
2. Set `submission_start` to future date
3. Log in as student
4. Go to "MPA Themen"
5. Verify status shows "Einreichung startet bald"
6. Verify submission forms are disabled
7. Log in as admin
8. Set `submission_start` to past date, `submission_end` to past date
9. Log in as student
10. Verify status shows "Einreichung geschlossen"
11. Log in as admin
12. Set dates to current period
13. Verify submission is enabled

**Expected Result**: Submission forms only active during configured time period

---

## Automated Checks

### Database Integrity
```sql
-- Check all subjects have required fields
SELECT * FROM subjects WHERE name IS NULL OR short_description IS NULL;
-- Should return 0 rows

-- Check all topics belong to valid students and subjects
SELECT t.* FROM mpa_topics t 
LEFT JOIN users u ON t.user_id = u.id 
LEFT JOIN subjects s ON t.subject_id = s.id 
WHERE u.id IS NULL OR s.id IS NULL;
-- Should return 0 rows

-- Check no student has more than 3 topics
SELECT user_id, COUNT(*) as count FROM mpa_topics GROUP BY user_id HAVING count > 3;
-- Should return 0 rows

-- Check topic numbers are 1, 2, or 3
SELECT * FROM mpa_topics WHERE topic_number NOT IN (1, 2, 3);
-- Should return 0 rows
```

### Security Checks
1. Verify SQL injection protection: Try submitting topics with SQL in title/description
2. Verify XSS protection: Try submitting topics with JavaScript in fields
3. Verify authorization: Try accessing teacher pages as student (should fail)
4. Verify authorization: Try accessing admin pages as teacher (should fail)

---

## Performance Tests

### Load Test
1. Create 100 students
2. Have each submit 3 topics
3. Assign 10 teachers
4. Measure page load times:
   - Student submission page: < 2 seconds
   - Teacher dashboard: < 3 seconds
   - Admin subjects page: < 2 seconds

---

## Regression Tests (Legacy Features)

Verify that existing "Berufsmesse" features still work:
1. Admin can manage exhibitors
2. Admin can manage rooms
3. Students can view exhibitors
4. Registration system still functions

---

## Known Issues / Limitations

1. Teacher selection is optional - topics without teachers assigned can't be reviewed by any specific teacher
2. No email notifications (would be a good enhancement)
3. No file upload capability for topic documents (could be added)
4. No search/filter on student submission page for large subject lists

---

## Next Steps for Production

1. Configure proper submission dates in settings
2. Add all required subjects
3. Create all teacher accounts
4. Import student accounts
5. Test with small group before full rollout
6. Set up backups
7. Consider adding email notifications
8. Consider adding deadline reminders
