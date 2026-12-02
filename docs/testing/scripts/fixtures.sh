#!/bin/bash
# Test data for the Cloud-SLiMS system test run (fictional people only, NFR8).
# Usage: fixtures.sh <database> <slims_root>
set -e
DB=$1; ROOT=$2
h() { php -r 'echo password_hash($argv[1], PASSWORD_BCRYPT);' "$1"; }
SP=$(h 'Student#2026'); LP=$(h 'Library#2026')
mysql "$DB" <<SQL
-- Loan rules under test: 2 loans, 7 days, Rp 1,000 per late day, 2 reservations
UPDATE mst_member_type SET loan_limit=2, loan_periode=7, fine_each_day=1000, grace_periode=0, enable_reserve=1, reserve_limit=2 WHERE member_type_id=1;
-- Students: two active, one expired, one pending
INSERT INTO member (member_id, member_name, gender, member_type_id, member_email, inst_name, member_since_date, register_date, expire_date, is_pending, mpasswd, input_date, last_update) VALUES
 ('1740838','Siti Rahma',0,1,'siti.rahma@example.test','SMPN 174 Jakarta',CURDATE(),CURDATE(),DATE_ADD(CURDATE(),INTERVAL 1 YEAR),0,'$SP',CURDATE(),CURDATE()),
 ('1740839','Budi Santoso',1,1,'budi.santoso@example.test','SMPN 174 Jakarta',CURDATE(),CURDATE(),DATE_ADD(CURDATE(),INTERVAL 1 YEAR),0,'$SP',CURDATE(),CURDATE()),
 ('1740840','Dewi Lestari',0,1,'dewi.lestari@example.test','SMPN 174 Jakarta',DATE_SUB(CURDATE(),INTERVAL 2 YEAR),DATE_SUB(CURDATE(),INTERVAL 2 YEAR),DATE_SUB(CURDATE(),INTERVAL 30 DAY),0,'$SP',CURDATE(),CURDATE()),
 ('1740841','Andi Pratama',1,1,'andi.pratama@example.test','SMPN 174 Jakarta',CURDATE(),CURDATE(),DATE_ADD(CURDATE(),INTERVAL 1 YEAR),1,'$SP',CURDATE(),CURDATE());
-- Librarian group: catalog, circulation, members, reports. No System module.
INSERT INTO user_group (group_id, group_name, input_date, last_update) VALUES (2,'Librarian',CURDATE(),CURDATE());
INSERT INTO group_access (group_id, module_id, r, w) VALUES (2,1,1,1),(2,2,1,1),(2,3,1,1),(2,7,1,0);
INSERT INTO user (username, realname, passwd, user_type, groups, input_date, last_update) VALUES ('rina','Rina Wulandari','$LP',2,'a:1:{i:0;s:1:"2";}',CURDATE(),CURDATE());
-- One public attachment, to prove that file restore works (TC-23)
INSERT INTO files (file_id, file_title, file_name, file_dir, mime_type, uploader_id, input_date, last_update) VALUES (1,'Library guide (test attachment)','test-guide.pdf','','application/pdf',1,NOW(),NOW());
INSERT INTO biblio_attachment (biblio_id, file_id, placement, access_type) VALUES (8,1,'link','public');
SQL
# a small valid PDF
printf '%%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj 3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\ntrailer<</Root 1 0 R>>\n%%%%EOF\n' > "$ROOT/repository/test-guide.pdf"
chown www-data:www-data "$ROOT/repository/test-guide.pdf"
echo "fixtures loaded into $DB"
