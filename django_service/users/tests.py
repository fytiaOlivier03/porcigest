import hashlib
import hmac
import json
import time

from cryptography.fernet import Fernet
from django.core.cache import cache
from django.db import connection
from django.test import Client, TestCase, override_settings

from .models import User

TEST_ENCRYPTION_KEY = Fernet.generate_key().decode("ascii")
TEST_INTERNAL_SECRET = "test-internal-secret"


@override_settings(
    FIELD_ENCRYPTION_KEY=TEST_ENCRYPTION_KEY,
    INTERNAL_API_SECRET=TEST_INTERNAL_SECRET,
    SECRET_KEY="test-django-secret",
)
class IdentityAuthenticationTests(TestCase):
    def setUp(self) -> None:
        cache.clear()
        self.client = Client()
        self.user = User.objects.create_user(
            external_id=42,
            email="agent@example.test",
            name="Agent Example",
            phone="+261340000000",
            password="correct-password",
        )
        self.payload = json.dumps(
            {"email": self.user.email, "password": "correct-password"},
            separators=(",", ":"),
        ).encode()

    def _headers(self, body: bytes | None = None, nonce: str = "a" * 32) -> dict[str, str]:
        request_body = self.payload if body is None else body
        timestamp = str(int(time.time()))
        message = b".".join((timestamp.encode(), nonce.encode(), request_body))
        signature = hmac.new(
            TEST_INTERNAL_SECRET.encode(),
            message,
            hashlib.sha256,
        ).hexdigest()

        return {
            "HTTP_X_INTERNAL_TIMESTAMP": timestamp,
            "HTTP_X_INTERNAL_NONCE": nonce,
            "HTTP_X_INTERNAL_SIGNATURE": signature,
        }

    def test_valid_signed_credentials_return_the_local_identity_reference(self) -> None:
        response = self.client.post(
            "/api/internal/authenticate",
            data=self.payload,
            content_type="application/json",
            **self._headers(),
        )

        self.assertEqual(response.status_code, 200)
        self.assertEqual(response.json(), {"external_id": 42})

    def test_invalid_password_is_rejected(self) -> None:
        body = json.dumps(
            {"email": self.user.email, "password": "incorrect"},
            separators=(",", ":"),
        ).encode()
        response = self.client.post(
            "/api/internal/authenticate",
            data=body,
            content_type="application/json",
            **self._headers(body, nonce="b" * 32),
        )

        self.assertEqual(response.status_code, 401)

    def test_inactive_identity_is_rejected(self) -> None:
        self.user.is_active = False
        self.user.save(update_fields=["is_active"])
        response = self.client.post(
            "/api/internal/authenticate",
            data=self.payload,
            content_type="application/json",
            **self._headers(nonce="d" * 32),
        )

        self.assertEqual(response.status_code, 401)

    def test_replayed_internal_request_is_rejected(self) -> None:
        headers = self._headers()
        first_response = self.client.post(
            "/api/internal/authenticate",
            data=self.payload,
            content_type="application/json",
            **headers,
        )
        second_response = self.client.post(
            "/api/internal/authenticate",
            data=self.payload,
            content_type="application/json",
            **headers,
        )

        self.assertEqual(first_response.status_code, 200)
        self.assertEqual(second_response.status_code, 403)

    def test_tampered_internal_request_is_rejected(self) -> None:
        headers = self._headers()
        response = self.client.post(
            "/api/internal/authenticate",
            data=b'{"email":"agent@example.test","password":"tampered"}',
            content_type="application/json",
            **headers,
        )

        self.assertEqual(response.status_code, 403)

    def test_user_personal_fields_are_encrypted_in_the_database(self) -> None:
        with connection.cursor() as cursor:
            cursor.execute(
                "SELECT email, name, phone, password FROM identity_users WHERE id = %s",
                [self.user.id],
            )
            stored_email, stored_name, stored_phone, stored_password = cursor.fetchone()

        self.assertNotEqual(stored_email, "agent@example.test")
        self.assertNotEqual(stored_name, "Agent Example")
        self.assertNotEqual(stored_phone, "+261340000000")
        self.assertNotEqual(stored_password, "correct-password")
        decrypted_user = User.objects.get(pk=self.user.pk)
        self.assertEqual(decrypted_user.email, "agent@example.test")
        self.assertEqual(decrypted_user.name, "Agent Example")
        self.assertEqual(decrypted_user.phone, "+261340000000")

    def test_case_insensitive_email_lookup_authenticates(self) -> None:
        body = json.dumps(
            {"email": "AGENT@EXAMPLE.TEST", "password": "correct-password"},
            separators=(",", ":"),
        ).encode()
        response = self.client.post(
            "/api/internal/authenticate",
            data=body,
            content_type="application/json",
            **self._headers(body, nonce="c" * 32),
        )

        self.assertEqual(response.status_code, 200)
        self.assertEqual(response.json(), {"external_id": 42})

    def test_signed_profile_read_returns_the_encrypted_phone_value(self) -> None:
        body = json.dumps(
            {"action": "read", "external_id": 42},
            separators=(",", ":"),
        ).encode()
        response = self.client.post(
            "/api/internal/profile",
            data=body,
            content_type="application/json",
            **self._headers(body, nonce="e" * 32),
        )

        self.assertEqual(response.status_code, 200)
        self.assertEqual(response.json(), {"phone": "+261340000000"})

    def test_signed_profile_update_changes_encrypted_fields_and_password_only(self) -> None:
        body = json.dumps(
            {
                "action": "update",
                "external_id": 42,
                "current_password": "correct-password",
                "name": "Nouvel Agent",
                "email": "new-agent@example.test",
                "phone": "+261330000000",
                "new_password": "new-password",
                "role": "admin",
                "is_active": False,
            },
            separators=(",", ":"),
        ).encode()
        response = self.client.post(
            "/api/internal/profile",
            data=body,
            content_type="application/json",
            **self._headers(body, nonce="f" * 32),
        )

        self.assertEqual(response.status_code, 200)
        self.assertEqual(response.json(), {"external_id": 42})
        self.user.refresh_from_db()
        self.assertEqual(self.user.name, "Nouvel Agent")
        self.assertEqual(self.user.email, "new-agent@example.test")
        self.assertEqual(self.user.phone, "+261330000000")
        self.assertEqual(self.user.role, "agent")
        self.assertTrue(self.user.is_active)
        self.assertTrue(self.user.check_password("new-password"))
        self.assertFalse(self.user.check_password("correct-password"))

        with connection.cursor() as cursor:
            cursor.execute(
                "SELECT email, name, phone FROM identity_users WHERE id = %s",
                [self.user.id],
            )
            stored_email, stored_name, stored_phone = cursor.fetchone()

        self.assertNotEqual(stored_email, "new-agent@example.test")
        self.assertNotEqual(stored_name, "Nouvel Agent")
        self.assertNotEqual(stored_phone, "+261330000000")

    def test_profile_update_rejects_an_incorrect_current_password(self) -> None:
        body = json.dumps(
            {
                "action": "update",
                "external_id": 42,
                "current_password": "wrong-password",
                "name": "Changed Name",
                "email": "changed@example.test",
                "phone": "+261330000000",
            },
            separators=(",", ":"),
        ).encode()
        response = self.client.post(
            "/api/internal/profile",
            data=body,
            content_type="application/json",
            **self._headers(body, nonce="1" * 32),
        )

        self.assertEqual(response.status_code, 401)
        self.user.refresh_from_db()
        self.assertEqual(self.user.name, "Agent Example")
        self.assertEqual(self.user.email, "agent@example.test")

    def test_profile_update_rejects_an_email_owned_by_another_identity(self) -> None:
        User.objects.create_user(
            external_id=43,
            email="taken@example.test",
            name="Other Agent",
            password="another-password",
        )
        body = json.dumps(
            {
                "action": "update",
                "external_id": 42,
                "current_password": "correct-password",
                "name": "Changed Name",
                "email": "taken@example.test",
                "phone": "",
            },
            separators=(",", ":"),
        ).encode()
        response = self.client.post(
            "/api/internal/profile",
            data=body,
            content_type="application/json",
            **self._headers(body, nonce="2" * 32),
        )

        self.assertEqual(response.status_code, 409)
        self.user.refresh_from_db()
        self.assertEqual(self.user.name, "Agent Example")
        self.assertEqual(self.user.email, "agent@example.test")
