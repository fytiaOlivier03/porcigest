from django.contrib.auth.base_user import AbstractBaseUser, BaseUserManager
from django.db import models

from .crypto import email_lookup_hash
from .fields import EncryptedTextField


class UserManager(BaseUserManager):
    def create_user(
        self,
        external_id: int,
        email: str,
        name: str,
        password: str,
        phone: str = "",
        role: str = "agent",
        is_active: bool = True,
    ) -> "User":
        if not email:
            raise ValueError("An email address is required.")
        if not password:
            raise ValueError("A password is required.")

        user = self.model(
            external_id=external_id,
            email=email.strip(),
            email_lookup_hash=email_lookup_hash(email),
            name=name,
            phone=phone,
            role=role,
            is_active=is_active,
        )
        user.set_password(password)
        user.save(using=self._db)

        return user


class User(AbstractBaseUser):
    external_id = models.PositiveBigIntegerField(unique=True)
    email = EncryptedTextField()
    email_lookup_hash = models.CharField(max_length=64, unique=True, db_index=True)
    name = EncryptedTextField()
    phone = EncryptedTextField(blank=True, default="")
    role = models.CharField(max_length=32, default="agent")
    is_active = models.BooleanField(default=True)

    objects = UserManager()

    USERNAME_FIELD = "email_lookup_hash"
    REQUIRED_FIELDS = []

    class Meta:
        db_table = "identity_users"

    def __str__(self) -> str:
        return self.email
