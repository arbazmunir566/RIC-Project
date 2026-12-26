USE campusos_db;

CREATE TABLE IF NOT EXISTS subjects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  code VARCHAR(30) NULL,
  UNIQUE KEY uq_subject_code (code)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS enrollments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL,
  class_id INT UNSIGNED NOT NULL,
  section_id INT UNSIGNED NULL,
  academic_year_id INT UNSIGNED NULL,
  status ENUM('active','completed','transferred','withdrawn') NOT NULL DEFAULT 'active',
  roll_number VARCHAR(30) NULL,
  UNIQUE KEY uq_student_year_class (student_id,class_id,academic_year_id),
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
  FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE SET NULL,
  FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS staff (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  employee_number VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  department VARCHAR(80) NULL,
  position VARCHAR(80) NULL,
  phone VARCHAR(30) NULL,
  status ENUM('active','inactive','on_leave') NOT NULL DEFAULT 'active',
  joining_date DATE NULL,
  salary DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS exams (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  academic_year_id INT UNSIGNED NULL,
  class_id INT UNSIGNED NULL,
  exam_date DATE NULL,
  status ENUM('draft','published','completed') NOT NULL DEFAULT 'draft',
  FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE SET NULL,
  FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS exam_schedules (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exam_id INT UNSIGNED NOT NULL,
  subject_id INT UNSIGNED NOT NULL,
  exam_date DATE NOT NULL,
  start_time TIME NULL,
  end_time TIME NULL,
  max_marks DECIMAL(7,2) UNSIGNED NOT NULL DEFAULT 100,
  FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS marks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  exam_id INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  subject_id INT UNSIGNED NOT NULL,
  obtained_marks DECIMAL(7,2) UNSIGNED NOT NULL,
  max_marks DECIMAL(7,2) UNSIGNED NOT NULL,
  remarks VARCHAR(255) NULL,
  UNIQUE KEY uq_exam_student_subject (exam_id,student_id,subject_id),
  FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS diary_entries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  class_id INT UNSIGNED NULL,
  subject_id INT UNSIGNED NULL,
  title VARCHAR(180) NOT NULL,
  content TEXT NOT NULL,
  due_date DATE NULL,
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sender_id INT UNSIGNED NOT NULL,
  receiver_id INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NULL,
  subject VARCHAR(180) NULL,
  body TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(100) PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS parent_guardian_links (
  guardian_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (guardian_id,user_id),
  FOREIGN KEY (guardian_id) REFERENCES guardians(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT IGNORE INTO classes (name, level) VALUES
('Matric 9th',9),('Matric 10th',10),('ICS Part I',11),('ICS Part II',12),
('FSc Pre-Medical Part I',11),('FSc Pre-Medical Part II',12),
('ICom Part I',11),('ICom Part II',12);

INSERT IGNORE INTO subjects (name, code) VALUES
('English','ENG'),('Urdu','URD'),('Mathematics','MATH'),('Physics','PHY'),
('Chemistry','CHEM'),('Biology','BIO'),('Computer Science','CS'),
('Pakistan Studies','PAK'),('Islamic Studies','ISL'),('Economics','ECO'),
('Accounting','ACC'),('Principles of Commerce','POC');

CREATE TABLE IF NOT EXISTS timetable_entries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  class_id INT UNSIGNED NOT NULL,
  section_id INT UNSIGNED NULL,
  subject_id INT UNSIGNED NOT NULL,
  teacher_id INT UNSIGNED NULL,
  day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  room VARCHAR(50) NULL,
  FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
  FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE SET NULL,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
  FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL,
  UNIQUE KEY uq_timetable_slot (class_id,section_id,day_of_week,start_time)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS salary_payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id INT UNSIGNED NULL,
  teacher_id INT UNSIGNED NULL,
  employee_name VARCHAR(120) NOT NULL,
  month CHAR(7) NOT NULL,
  basic_salary DECIMAL(12,2) UNSIGNED NOT NULL,
  allowances DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0,
  deductions DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0,
  net_salary DECIMAL(12,2) UNSIGNED NOT NULL,
  paid_at TIMESTAMP NULL,
  created_by INT UNSIGNED NULL,
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL,
  FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  UNIQUE KEY uq_salary_month (staff_id,teacher_id,month)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS website_pages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(120) NOT NULL UNIQUE,
  title VARCHAR(180) NOT NULL,
  content MEDIUMTEXT NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS communication_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  channel ENUM('whatsapp','sms','email','manual') NOT NULL,
  recipient VARCHAR(190) NOT NULL,
  template_name VARCHAR(100) NULL,
  message TEXT NOT NULL,
  status ENUM('draft','queued','simulated','sent','failed') NOT NULL DEFAULT 'draft',
  provider_reference VARCHAR(190) NULL,
  created_by INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS permissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  permission_key VARCHAR(120) NOT NULL UNIQUE,
  module VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id,permission_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS employee_loans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id INT UNSIGNED NULL,
  teacher_id INT UNSIGNED NULL,
  employee_name VARCHAR(120) NOT NULL,
  principal_amount DECIMAL(12,2) UNSIGNED NOT NULL,
  monthly_deduction DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0,
  balance DECIMAL(12,2) UNSIGNED NOT NULL,
  status ENUM('active','completed','cancelled') NOT NULL DEFAULT 'active',
  issue_date DATE NOT NULL,
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL,
  FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS leave_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  staff_id INT UNSIGNED NULL,
  teacher_id INT UNSIGNED NULL,
  employee_name VARCHAR(120) NOT NULL,
  leave_type VARCHAR(50) NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  reason VARCHAR(255) NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL,
  FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS teacher_assignments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT UNSIGNED NOT NULL,
  class_id INT UNSIGNED NOT NULL,
  section_id INT UNSIGNED NULL,
  subject_id INT UNSIGNED NULL,
  academic_year_id INT UNSIGNED NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  UNIQUE KEY uq_teacher_assignment (teacher_id,class_id,section_id,subject_id),
  FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE,
  FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
  FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
  FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip_address VARCHAR(45) NOT NULL,
  email VARCHAR(190) NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  succeeded TINYINT(1) NOT NULL DEFAULT 0,
  INDEX idx_login_ip_time (ip_address,attempted_at)
) ENGINE=InnoDB;

INSERT IGNORE INTO permissions (name,permission_key,module) VALUES
('Manage users','users.manage','System'),('Manage roles','roles.manage','System'),
('Manage settings','settings.manage','System'),('View activity logs','logs.view','System'),
('Manage students','students.manage','Academic'),('View students','students.view','Academic'),
('Manage admissions','admissions.manage','Academic'),('Manage attendance','attendance.manage','Academic'),
('Manage examinations','exams.manage','Academic'),('View results','results.view','Academic'),
('Manage fees','fees.manage','Finance'),('Collect payments','payments.collect','Finance'),
('Manage expenses','expenses.manage','Finance'),('Manage staff','staff.manage','Human Resources'),
('Manage announcements','announcements.manage','Communication'),('Send messages','messages.send','Communication'),
('View analytics','analytics.view','Analytics');

CREATE TABLE IF NOT EXISTS user_student_links (
  user_id INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id,student_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB;
