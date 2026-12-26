USE campusos_db;

INSERT INTO users (name,email,password_hash,status) VALUES
('Demo Teacher','teacher@campusos.local','$2y$10$cegwwqnZPrlBJhmN3c2EvOEXtuWe69322gM47tyCuAvbmACch5IZ.','active')
ON DUPLICATE KEY UPDATE name=VALUES(name),password_hash=VALUES(password_hash),status='active';

INSERT INTO users (name,email,password_hash,status) VALUES
('Demo Accountant','accountant@campusos.local','$2y$10$cegwwqnZPrlBJhmN3c2EvOEXtuWe69322gM47tyCuAvbmACch5IZ.','active')
ON DUPLICATE KEY UPDATE name=VALUES(name),password_hash=VALUES(password_hash),status='active';

INSERT INTO users (name,email,password_hash,status) VALUES
('Demo Parent','parent@campusos.local','$2y$10$cegwwqnZPrlBJhmN3c2EvOEXtuWe69322gM47tyCuAvbmACch5IZ.','active')
ON DUPLICATE KEY UPDATE name=VALUES(name),password_hash=VALUES(password_hash),status='active';

INSERT INTO users (name,email,password_hash,status) VALUES
('Demo Student','student@campusos.local','$2y$10$cegwwqnZPrlBJhmN3c2EvOEXtuWe69322gM47tyCuAvbmACch5IZ.','active')
ON DUPLICATE KEY UPDATE name=VALUES(name),password_hash=VALUES(password_hash),status='active';

INSERT IGNORE INTO user_roles(user_id,role_id)
SELECT u.id,r.id FROM users u JOIN roles r ON r.slug='teacher' WHERE u.email='teacher@campusos.local';

INSERT IGNORE INTO user_roles(user_id,role_id)
SELECT u.id,r.id FROM users u JOIN roles r ON r.slug='accountant' WHERE u.email='accountant@campusos.local';

INSERT IGNORE INTO user_roles(user_id,role_id)
SELECT u.id,r.id FROM users u JOIN roles r ON r.slug='parent' WHERE u.email='parent@campusos.local';

INSERT IGNORE INTO user_roles(user_id,role_id)
SELECT u.id,r.id FROM users u JOIN roles r ON r.slug='student' WHERE u.email='student@campusos.local';

INSERT IGNORE INTO students(student_number,first_name,last_name,gender,status)
VALUES('STU-DEMO-001','Demo','Student','other','active');

INSERT IGNORE INTO guardians(name,phone,email,relationship)
VALUES('Demo Guardian','03000000000','guardian@campusos.local','Parent');

INSERT IGNORE INTO student_guardians(student_id,guardian_id,is_primary)
SELECT s.id,g.id,1
FROM students s JOIN guardians g ON g.email='guardian@campusos.local'
WHERE s.student_number='STU-DEMO-001';

INSERT IGNORE INTO user_student_links(user_id,student_id)
SELECT u.id,s.id
FROM users u JOIN students s ON s.student_number='STU-DEMO-001'
WHERE u.email='student@campusos.local';

INSERT IGNORE INTO parent_guardian_links(guardian_id,user_id)
SELECT g.id,u.id
FROM guardians g JOIN users u ON u.email='parent@campusos.local'
WHERE g.email='guardian@campusos.local';

INSERT IGNORE INTO teachers(employee_number,user_id,first_name,last_name,phone,employment_status,joining_date)
SELECT 'TCH-DEMO-001',u.id,'Demo','Teacher','03000000001','active','2026-04-01'
FROM users u WHERE u.email='teacher@campusos.local';

UPDATE teachers t
JOIN users u ON u.id=t.user_id
SET t.user_id=u.id
WHERE u.email='teacher@campusos.local';

INSERT IGNORE INTO teacher_assignments(teacher_id,class_id,section_id,subject_id,academic_year_id,status)
SELECT t.id,c.id,NULL,s.id,a.id,'active'
FROM teachers t
JOIN users u ON u.id=t.user_id
JOIN classes c ON c.name='Matric 10th'
JOIN subjects s ON s.code='ENG'
JOIN academic_years a ON a.is_current=1
WHERE u.email='teacher@campusos.local';

INSERT IGNORE INTO enrollments(student_id,class_id,section_id,academic_year_id,status,roll_number)
SELECT s.id,c.id,NULL,a.id,'active','R-001'
FROM students s JOIN classes c ON c.name='Matric 10th'
JOIN academic_years a ON a.is_current=1
WHERE s.student_number='STU-DEMO-001';
