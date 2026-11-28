-- DegreePath database. Import in phpMyAdmin (Import tab) or run: mysql -u root < database.sql
CREATE DATABASE IF NOT EXISTS degreepath CHARACTER SET utf8mb4;
USE degreepath;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS student_courses, prerequisites, program_requirements, users, courses, programs;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE programs (
  program_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255)
);
CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','admin') NOT NULL DEFAULT 'student',
  program_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (program_id) REFERENCES programs(program_id) ON DELETE SET NULL
);
CREATE TABLE courses (
  course_id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(10) NOT NULL UNIQUE,
  title VARCHAR(120) NOT NULL,
  credits TINYINT NOT NULL CHECK (credits BETWEEN 1 AND 6),
  level SMALLINT NOT NULL DEFAULT 100,
  description TEXT
);
CREATE TABLE program_requirements (
  req_id INT AUTO_INCREMENT PRIMARY KEY,
  program_id INT NOT NULL,
  course_id INT NOT NULL,
  category ENUM('Core','Elective','General Education') NOT NULL,
  UNIQUE KEY uq_prog_course (program_id, course_id),
  FOREIGN KEY (program_id) REFERENCES programs(program_id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE
);
CREATE TABLE prerequisites (
  course_id INT NOT NULL,
  prereq_id INT NOT NULL,
  PRIMARY KEY (course_id, prereq_id),
  FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE,
  FOREIGN KEY (prereq_id) REFERENCES courses(course_id) ON DELETE CASCADE
);
CREATE TABLE student_courses (
  sc_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  course_id INT NOT NULL,
  status ENUM('Completed','In Progress','Planned') NOT NULL DEFAULT 'Planned',
  grade VARCHAR(3) NULL,
  term VARCHAR(20) NULL,
  UNIQUE KEY uq_user_course (user_id, course_id),
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(course_id) ON DELETE CASCADE
);

INSERT INTO programs (name, description) VALUES
('BSc Computer Science','Software, databases and computing fundamentals'),
('BBA Business Administration','Management, accounting and marketing');

INSERT INTO courses (code,title,credits,level,description) VALUES
('CS101','Introduction to Programming',3,100,'Programming basics'),
('CS102','Data Structures',3,100,'Lists, trees, graphs'),
('CS201','Databases',3,200,'Relational design and SQL'),
('CS202','Web Development',3,200,'HTML, CSS, PHP, MySQL'),
('CS301','Software Engineering',3,300,'Teams, process and design'),
('CS302','Operating Systems',3,300,'Processes, memory, files'),
('MATH101','Calculus I',3,100,'Limits and derivatives'),
('MATH201','Discrete Mathematics',3,200,'Logic, sets, graphs'),
('ENG101','Academic Writing',3,100,'Essay and report writing'),
('CS401','Capstone Project',4,400,'Final team project'),
('CS310','AI Fundamentals',3,300,'Search and learning basics'),
('STAT201','Statistics',3,200,'Probability and inference'),
('BUS101','Introduction to Business',3,100,'Business foundations'),
('ACC101','Financial Accounting',3,100,'Accounting basics'),
('BUS201','Marketing',3,200,'Marketing principles'),
('BUS301','Operations Management',3,300,'Process and supply chain');

INSERT INTO prerequisites (course_id,prereq_id) VALUES
(2,1),(3,2),(4,1),(5,3),(5,4),(6,2),(8,7),(10,5),(11,2),(11,8),(12,7),(15,13),(16,15),(16,14);

INSERT INTO program_requirements (program_id,course_id,category) VALUES
(1,1,'Core'),(1,2,'Core'),(1,3,'Core'),(1,4,'Core'),(1,5,'Core'),(1,6,'Core'),(1,7,'Core'),(1,8,'Core'),(1,10,'Core'),
(1,9,'General Education'),(1,11,'Elective'),(1,12,'Elective'),
(2,13,'Core'),(2,14,'Core'),(2,15,'Core'),(2,16,'Core'),(2,9,'General Education'),(2,12,'Elective');
-- No accounts are seeded. Create the initial admin using setup_admin.php; public registrations receive the student role.
