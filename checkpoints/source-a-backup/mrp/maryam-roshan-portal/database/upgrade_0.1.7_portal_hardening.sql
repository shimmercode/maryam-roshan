-- Maryam Roshan Portal 0.1.7 — checkout/RBAC/accounting hardening
SET NAMES utf8mb4;

INSERT INTO roles (slug,name,description,is_system) VALUES
('SUPERVISOR','سوپروایزر / مدیر داخلی','سطح میانی: عملیات روزانه + مشاهده حسابداری و گزارش‌های مالی',1)
ON DUPLICATE KEY UPDATE name=VALUES(name), description=VALUES(description);

INSERT INTO role_permissions(role_id,permission_id)
SELECT r.id,p.id FROM roles r JOIN permissions p ON p.slug IN (
'dashboard.view','customers.view','customers.create','customers.edit',
'appointments.view','appointments.create','appointments.edit','appointments.cancel',
'services.view','staff.view','staff.edit','finance.view','finance.create',
'inventory.view','inventory.manage','reports.view','commissions.view','reviews.manage',
'accounting.view','ai.view','ai.run','forms.view'
) WHERE r.slug='SUPERVISOR'
AND NOT EXISTS(SELECT 1 FROM role_permissions rp WHERE rp.role_id=r.id AND rp.permission_id=p.id);

-- Customer role is isolated: portal routes use customer_id derived from the authenticated user.
-- No admin permission is granted to CUSTOMER.

INSERT INTO settings(setting_key,setting_value,type,group_name,label,is_public)
VALUES ('portal_access_model','THREE_TIER','STRING','security','مدل دسترسی سه‌سطحی',0)
ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value);

INSERT INTO settings(setting_key,setting_value,type,group_name,label,is_public)
VALUES ('accounting_workspace_separate','1','BOOL','accounting','حسابداری در تب مستقل',0)
ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value);

-- invoice_number is already unique in the base schema; no duplicate index is added here.
