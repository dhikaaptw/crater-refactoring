CREATE DATABASE IF NOT EXISTS crater_re_before CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON crater_re_before.* TO 'crater'@'localhost';
CREATE DATABASE IF NOT EXISTS crater_re_refactor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON crater_re_refactor.* TO 'crater'@'localhost';
CREATE DATABASE IF NOT EXISTS crater_re_after CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON crater_re_after.* TO 'crater'@'localhost';
CREATE DATABASE IF NOT EXISTS crater_re_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON crater_re_test.* TO 'crater'@'localhost';
