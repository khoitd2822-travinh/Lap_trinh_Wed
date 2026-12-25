ALTER TABLE reservation_chat_workflow
    ADD COLUMN verification_user_id INT UNSIGNED NULL,
    ADD CONSTRAINT fk_claim_verification_user FOREIGN KEY (verification_user_id) REFERENCES users(id) ON DELETE SET NULL;
