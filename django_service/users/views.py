import hmac
import re
import time

from django.contrib.auth.hashers import check_password, make_password
from django.conf import settings
from django.core.cache import cache
from django.core.exceptions import ValidationError
from django.core.validators import validate_email
from django.db import IntegrityError, transaction
from django.http import HttpRequest, JsonResponse
from django.views.decorators.csrf import csrf_exempt
from django.views.decorators.http import require_POST

from .crypto import email_lookup_hash, parse_json_body, request_signature
from .models import User

NONCE_PATTERN = re.compile(r"^[a-f0-9]{32}$")
MAX_BODY_SIZE = 8_192


def _internal_request_error(request: HttpRequest) -> JsonResponse | None:
    if not settings.INTERNAL_API_SECRET:
        return JsonResponse({"message": "Internal authentication is not configured."}, status=503)
    if len(request.body) > MAX_BODY_SIZE:
        return JsonResponse({"message": "Request payload is too large."}, status=413)
    if not _is_trusted_request(request):
        return JsonResponse({"message": "Invalid internal request signature."}, status=403)

    return None


def _is_trusted_request(request: HttpRequest) -> bool:
    timestamp = request.headers.get("X-Internal-Timestamp", "")
    nonce = request.headers.get("X-Internal-Nonce", "")
    supplied_signature = request.headers.get("X-Internal-Signature", "")

    if (
        not timestamp.isascii()
        or not timestamp.isdigit()
        or len(timestamp) > 12
        or not NONCE_PATTERN.fullmatch(nonce)
        or not supplied_signature
    ):
        return False
    if abs(int(time.time()) - int(timestamp)) > settings.INTERNAL_API_MAX_AGE_SECONDS:
        return False

    expected_signature = request_signature(timestamp, nonce, request.body)
    if not hmac.compare_digest(expected_signature, supplied_signature):
        return False

    return cache.add(f"internal-api-nonce:{nonce}", True, timeout=settings.INTERNAL_API_MAX_AGE_SECONDS)


@csrf_exempt
@require_POST
def authenticate(request: HttpRequest) -> JsonResponse:
    error = _internal_request_error(request)
    if error is not None:
        return error

    payload = parse_json_body(request.body)
    email = payload.get("email") if payload else None
    password = payload.get("password") if payload else None
    if not isinstance(email, str) or not isinstance(password, str) or not email or not password:
        return JsonResponse({"message": "Email and password are required."}, status=422)

    user = User.objects.filter(email_lookup_hash=email_lookup_hash(email)).first()
    if user is None:
        check_password(password, make_password(None))
        return JsonResponse({"message": "Invalid credentials."}, status=401)
    if not user.is_active or not user.check_password(password):
        return JsonResponse({"message": "Invalid credentials."}, status=401)

    return JsonResponse({"external_id": user.external_id})


@csrf_exempt
@require_POST
def profile(request: HttpRequest) -> JsonResponse:
    error = _internal_request_error(request)
    if error is not None:
        return error

    payload = parse_json_body(request.body)
    action = payload.get("action") if payload else None
    external_id = payload.get("external_id") if payload else None

    if (
        not isinstance(action, str)
        or action not in {"read", "update"}
        or type(external_id) is not int
        or external_id < 1
    ):
        return JsonResponse({"message": "A valid account action and identity are required."}, status=422)

    user = User.objects.filter(external_id=external_id).first()
    if user is None:
        return JsonResponse({"message": "Identity not found."}, status=404)
    if not user.is_active:
        return JsonResponse({"message": "Identity is inactive."}, status=403)

    if action == "read":
        return JsonResponse({"phone": user.phone})

    current_password = payload.get("current_password")
    name = payload.get("name")
    email = payload.get("email")
    phone = payload.get("phone")
    new_password = payload.get("new_password")

    if (
        not isinstance(current_password, str)
        or not current_password
        or not user.check_password(current_password)
    ):
        return JsonResponse({"message": "Current password confirmation failed."}, status=401)
    if not isinstance(name, str) or not name.strip() or len(name.strip()) > 100:
        return JsonResponse({"message": "A valid name is required."}, status=422)
    if not isinstance(email, str) or not email.strip() or len(email.strip()) > 150:
        return JsonResponse({"message": "A valid email address is required."}, status=422)
    if not isinstance(phone, str) or len(phone) > 32:
        return JsonResponse({"message": "A valid phone number is required."}, status=422)
    if new_password is not None and (not isinstance(new_password, str) or len(new_password) < 8):
        return JsonResponse({"message": "The new password is invalid."}, status=422)

    normalized_email = email.strip()
    try:
        validate_email(normalized_email)
    except ValidationError:
        return JsonResponse({"message": "A valid email address is required."}, status=422)

    lookup_hash = email_lookup_hash(normalized_email)
    try:
        with transaction.atomic():
            if User.objects.exclude(pk=user.pk).filter(email_lookup_hash=lookup_hash).exists():
                return JsonResponse({"message": "Email address is already in use."}, status=409)

            user.name = name.strip()
            user.email = normalized_email
            user.email_lookup_hash = lookup_hash
            user.phone = phone
            fields = ["name", "email", "email_lookup_hash", "phone"]

            if new_password is not None:
                user.set_password(new_password)
                fields.append("password")

            user.save(update_fields=fields)
    except IntegrityError:
        return JsonResponse({"message": "Email address is already in use."}, status=409)

    return JsonResponse({"external_id": user.external_id})
