-- Store Binance Pay fee and receiver details alongside existing bank transfer details.
ALTER TABLE `app_visa_requests`
    ADD COLUMN `payment_method` VARCHAR(30) NULL DEFAULT NULL,
    ADD COLUMN `binance_pay_id` VARCHAR(255) NULL DEFAULT NULL,
    ADD COLUMN `binance_qr_code` VARCHAR(255) NULL DEFAULT NULL,
    ADD COLUMN `binance_pay_fee` DECIMAL(12,2) NULL DEFAULT NULL;
