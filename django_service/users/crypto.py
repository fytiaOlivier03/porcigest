import hashlib
import hmac
import json

from cryptography.fernet import Fernet, InvalidToken
from django.conf import settings
from django.core.exceptions import ImproperlyConfigured


def _fernet() -> Fernet:
    key = settings.FIELD_ENCRYPTION_KEY
    if not key:
        raise ImproperlyConfigured("FIELD_ENCRYPTION_KEY must be configured.")

    try:
        return Fernet(key.encode("ascii"))
    except (ValueError, UnicodeEncodeError) as error:
        raise ImproperlyConfigured("FIELD_ENCRYPTION_KEY is not a valid Fernet key.") from error


def encrypt(value: str) -> str:
    return _fernet().encrypt(value.encode("utf-8")).decode("ascii")


def decrypt(value: str) -> str:
    try:
        return _fernet().decrypt(value.encode("ascii")).decode("utf-8")
    except (InvalidToken, UnicodeEncodeError, UnicodeDecodeError) as error:
        raise ValueError("Encrypted user data could not be decrypted.") from error


def email_lookup_hash(email: str) -> str:
    normalized_email = email.strip().casefold()
    key = hashlib.sha256(f"{settings.SECRET_KEY}:porcigest-email-lookup-v1".encode()).digest()

    return hmac.new(key, normalized_email.encode("utf-8"), hashlib.sha256).hexdigest()


def request_signature(timestamp: str, nonce: str, body: bytes) -> str:
    secret = settings.INTERNAL_API_SECRET
    if not secret:
        raise ImproperlyConfigured("DJANGO_INTERNAL_API_SECRET must be configured.")

    message = b".".join((timestamp.encode("ascii"), nonce.encode("ascii"), body))

    return hmac.new(secret.encode("utf-8"), message, hashlib.sha256).hexdigest()


def parse_json_body(body: bytes) -> dict[str, object] | None:
    try:
        payload = json.loads(body)
    except (json.JSONDecodeError, UnicodeDecodeError):
        return None

    return payload if isinstance(payload, dict) else None
