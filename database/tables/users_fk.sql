ALTER TABLE users
    ADD CONSTRAINT fk_users_polling_unit
    FOREIGN KEY (polling_unit_id) REFERENCES polling_units(id) ON DELETE SET NULL;
