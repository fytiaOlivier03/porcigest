import hmac
import re
import time

from django.contrib.auth.hashers import check_password, make_password

from django.conf import settings
from django.core.cache import cache
from django.http import HttpRequest, JsonResponse
from django.views.decorators.csrf import csrf_exempt
from django.views.decorators.http import require_POST

from .crypto import email_lookup_hash, parse_json_body, request_signature
from .models import User

NONCE_PATTERN = re.compile(r"^[a-f0-9]{32}$")
MAX_BODY_SIZE = 8_192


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
    if not settings.INTERNAL_API_SECRET:
        return JsonResponse({"message": "Internal authentication is not configured."}, status=503)
    if len(request.body) > MAX_BODY_SIZE:
        return JsonResponse({"message": "Request payload is too large."}, status=413)
    if not _is_trusted_request(request):
        return JsonResponse({"message": "Invalid internal request signature."}, status=403)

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
