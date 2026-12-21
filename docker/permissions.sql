-- The MySQL image initially grants all privileges on this database.
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'bookloop'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON bookloop.* TO 'bookloop'@'%';
