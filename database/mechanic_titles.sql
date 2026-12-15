USE autoline_db;
-- Only exact known legacy titles, not role keys or custom job titles.
UPDATE employees SET job_title = 'Automotive Mechanic' WHERE LOWER(TRIM(job_title)) = 'automotive technician';
UPDATE employees SET job_title = 'Lead Automotive Mechanic' WHERE LOWER(TRIM(job_title)) = 'lead automotive technician';
UPDATE employees SET job_title = 'Mechanic' WHERE LOWER(TRIM(job_title)) = 'technician';
