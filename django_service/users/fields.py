from django.db import models

from .crypto import decrypt, encrypt


class EncryptedTextField(models.TextField):
    def from_db_value(self, value: str | None, expression: object, connection: object) -> str | None:
        if value is None:
            return None

        return decrypt(value)

    def get_prep_value(self, value: object) -> str | None:
        prepared_value = super().get_prep_value(value)
        if prepared_value is None:
            return None

        return encrypt(str(prepared_value))
